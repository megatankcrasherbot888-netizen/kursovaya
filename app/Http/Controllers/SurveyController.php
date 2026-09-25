<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Survey;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\SurveyEntry;
use App\Models\QuestionAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Exports\SurveyRawSheet;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\User;
use App\Exports\SurveyFullExport;
use App\Exports\SurveySummarySheet;

class SurveyController extends Controller
{

    private function getUserStats(User $user)
    {
        $createdCount = $user->surveys()->count();

        $takenCount = SurveyEntry::where('user_id', $user->id)->distinct('survey_id')->count();

        $receivedCount = SurveyEntry::whereHas('survey', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->count();

        return compact('createdCount', 'takenCount', 'receivedCount');
    }

    public function userProfile(User $user)
    {
        $isOwner = Auth::check() && Auth::id() === $user->id;

        $createdSurveys = $user->surveys()
            ->withCount('entries')
            ->where('is_blocked', false)
            ->when(!$isOwner, function($query) {
                $query->where('start_date', '<=', now());
                $query->where(function($q) {
                    $q->whereNull('end_date')
                        ->orWhere('is_infinite', true)
                        ->orWhere('end_date', '>', now());
                });
            })
            ->latest()
            ->paginate(5);


        return view('user.profile', [
            'user' => $user,
            'stats' => $this->getUserStats($user),
            'createdSurveys' => $createdSurveys,
        ]);



    }


    public function index(Request $request)
    {
        $query = Survey::query();

        $isMySurveys = $request->has('my') && Auth::check();

        if ($isMySurveys) {
            $query->where('user_id', Auth::id());
        } elseif (Auth::check()) {
            $query->where('user_id', '!=', Auth::id());
        }

        $query->where('is_blocked', false);


        if ($request->has('my')) {
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            } else {
                abort(403, 'Нужно авторизоваться');
            }
        }
        else {
            if (Auth::check()) {
                $query->whereIn('access_type', ['public', 'registered']);
            } else {
                $query->where('access_type', 'public');
            }

            $query->where('start_date', '<=', now());

            $query->where(function($q) {
                $q->whereNull('end_date')
                ->orWhere('is_infinite', true)
                ->orWhere('end_date', '>', now());
            });
        }

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }


        if ($request->has('filter') && $request->filter != 'all') {
            switch ($request->filter) {
                case 'today':
                    $query->whereDate('created_at', Carbon::today());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', Carbon::yesterday());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', Carbon::now()->month);
                    break;
                case 'year':
                    $query->whereYear('created_at', Carbon::now()->year);
                    break;
            }
        }

        $sortOrder = $request->get('sort', 'new');
        $query->orderBy('created_at', $sortOrder == 'old' ? 'asc' : 'desc');


        $topUsersData = \App\Models\SurveyEntry::select('user_id', DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('user')
            ->get();

        $topUsers = $topUsersData->map(function ($entry) {
            $user = $entry->user;

            $avatarPath = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);


            return [
                'id' => $user->id,
                'name' => $user->name,
                'count' => $entry->total,
                'is_admin' => $user->is_admin,
                'avatar' => $avatarPath,
            ];
        });

        $surveys = $query->paginate(6)->withQueryString();

        $completedSurveyIds = [];
        if (Auth::check()) {
            $completedSurveyIds = \App\Models\SurveyEntry::where('user_id', Auth::id())
                ->pluck('survey_id')
                ->toArray();
        } else {
            $completedSurveyIds = json_decode($request->cookie('completed_surveys', '[]'), true);
        }

        return view('surveys.index', compact('surveys', 'topUsers', 'completedSurveyIds'));
    }

    public function getLink($id)
    {
        $survey = Survey::findOrFail($id);

        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json([
            'link' => route('surveys.show', $survey->id)
        ]);
    }

    public function create(Request $request)
    {
        $survey = null;
        $surveyId = $request->query('edit');

        if ($surveyId) {
            $survey = Survey::with(['questions.options'])->findOrFail($surveyId);

            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для редактирования этого опроса.');
            }
        }

        return view('surveys.create', compact('survey'));
    }


    public function store(Request $request, Survey $survey = null)
    {
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'access_type' => 'required|in:public,registered,link',
            'start_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'is_infinite' => 'boolean',
            'end_date' => [
                'nullable',
                'date',
                'after:start_date',
                'required_if:is_infinite,0',
            ],
            'questions' => 'required|array|min:1',
            'questions.*.title' => 'required|string|max:500',
            'questions.*.type' => 'required|in:single_choice,multiple_choice,dropdown,text_input,file_upload',
            'questions.*.is_required' => 'nullable',
            'questions.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'questions.*.image_deleted' => 'nullable|in:0,1',
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*' => 'nullable|string|max:255',
        ], [
            'title.required' => 'Укажите название опроса.',
            'questions.required' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.min' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.*.image.image' => 'Загруженный файл должен быть изображением.',
            'questions.*.image.mimes' => 'Неверный формат изображения. Разрешены: jpeg, png, jpg, gif, svg.',
            'questions.*.title.required' => 'Заполните текст вопроса.',
            'questions.*.options.*.max' => 'Вариант ответа не должен превышать 255 символов.',
            'end_date.required_if' => 'Дата окончания обязательна, если опрос не является бессрочным.',
            'end_date.after' => 'Дата окончания должна быть позже даты начала.',
            'start_date.after_or_equal' => 'Дата начала опроса не может быть в прошлом.',
        ]);


        if ($survey && $survey->exists) {
            $id = $survey->id;

            if (Auth::id() !== $survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
                abort(403, 'У вас нет прав для обновления этого опроса.');
            }
            $survey->update([
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);

        } else {
            $survey = Survey::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'access_type' => $request->access_type,
                'start_date' => $request->start_date,
                'end_date' => $request->boolean('is_infinite') ? null : $request->end_date,
                'is_infinite' => $request->boolean('is_infinite'),
            ]);
            $id = $survey->id;
        }


        $incomingQuestionIds = [];
        $questionDataArray = $request->questions ?? [];

        foreach ($questionDataArray as $qData) {
            if (isset($qData['id'])) {
                $incomingQuestionIds[] = $qData['id'];
            }
        }

        $survey->questions()->whereNotIn('id', $incomingQuestionIds)->delete();

        $questionOrder = 0;
        foreach ($questionDataArray as $key => $qData) {

            $saveData = [
                'title' => $qData['title'],
                'type' => $qData['type'],
                'is_required' => isset($qData['is_required']),
                'order' => $questionOrder
            ];

            $question = null;

            if (isset($qData['id'])) {
                $question = \App\Models\Question::find($qData['id']);
            }

            $shouldDelete = isset($qData['image_deleted']) && $qData['image_deleted'] === '1';

            if ($shouldDelete) {
                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }
                $saveData['image_path'] = null;
            } elseif ($request->hasFile("questions.$key.image")) {

                if ($question && $question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }

                $saveData['image_path'] = $request->file("questions.$key.image")->store('question_images', 'public');
            } elseif (!$question) {

                $saveData['image_path'] = null;
            }

            if ($question) {
                $question->update($saveData);
            } else {
                $question = $survey->questions()->create($saveData);
            }


            if (in_array($qData['type'], ['single_choice', 'multiple_choice', 'dropdown'])) {


                $question->options()->delete();

                if (isset($qData['options']) && is_array($qData['options'])) {

                    $optionsToCreate = [];
                    foreach ($qData['options'] as $optText) {
                        if (!empty($optText)) {
                            $optionsToCreate[] = ['option_text' => $optText];
                        }
                    }

                    $question->options()->createMany($optionsToCreate);
                }
            }

            $questionOrder++;
        }


        $redirect = redirect()->route('admin.surveys')->with('success', 'Опрос успешно обновлен!');
        if (!$request->route('survey')) {
            $redirect = redirect()->route('surveys.index')->with('success', 'Опрос успешно создан!');

            if ($survey->access_type === 'link') {
                $redirect->with('link', route('surveys.show', $survey->id));
            }
        }


        return $redirect;
    }

    private function getSurveyCookieKey(Survey $survey)
    {
        $unique_string = $survey->id . '_' . $survey->created_at->timestamp;
        return 'survey_completed_' . md5($unique_string);
    }

    public function show($id, Request $request)
    {
        $survey = Survey::with(['questions.options'])->findOrFail($id);

        if ($survey->start_date && $survey->start_date->isFuture()) {
            if (!Auth::check() || Auth::id() !== $survey->user_id) {
                abort(403, 'Этот опрос еще не начался. Дата начала: ' . $survey->start_date->format('d.m.Y'));
            }
        }


        if (!$survey->is_infinite && $survey->end_date && $survey->end_date->isPast()) {
            abort(403, 'Этот опрос завершен, так как наступила дата его окончания.');
        }

        $fromProfile = $request->query('from_profile');
        $queryParameters = $fromProfile ? ['from_profile' => 1] : [];

        if (Auth::check()) {
            $existingEntry = SurveyEntry::where('survey_id', $survey->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($existingEntry) {
                $params = [
                    'entry_id' => $existingEntry->id
                ];

                if ($fromProfile) {
                    $params['from_profile'] = 1;
                }

                return redirect()->route('surveys.entry', $params)
                    ->with('warning', 'Вы уже прошли этот опрос.');
            }
        }

        if (!Auth::check()) {
            $guestKey = $this->getSurveyCookieKey($survey);
            $cookieValue = request()->cookie($guestKey);

            $completedArr = json_decode(request()->cookie('completed_surveys', '[]'), true);
            $isInArray = in_array($id, $completedArr);

            if (($cookieValue && $cookieValue !== '0') || $isInArray) {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        if ($survey->access_type == 'registered' && !Auth::check()) {
            abort(403, 'Этот опрос доступен только авторизованным пользователям.');
        }

        $survey->increment('views');


        session(['survey_start_' . $id => now()]);

        if (Auth::id() === $survey->user_id) {
            abort(403, 'Вы не можете проходить собственный опрос.');
        }

        return view('surveys.show', compact('survey'));
    }


    public function storeAnswer(Request $request, $id)
    {
        $survey = Survey::with('questions')->findOrFail($id);

        $rules = [];
        $messages = [];
        $questions = $survey->questions->sortBy('order');

        foreach ($questions as $index => $question) {
            $questionNumber = $index + 1;
            $inputName = 'answers.' . $question->id;

            if ($question->is_required) {
                $rules[$inputName] = 'required';
                $messages["answers.{$question->id}.required"] = "Этот вопрос обязателен";
            }

            if ($question->type === 'file_upload') {

                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule]));

                $messages["answers.{$question->id}.max"] = "Размер файла не должен превышать 2 МБ.";
            }

            if ($question->type === 'text_input') {
                $textRules = ['string', 'max:5000'];

                $existingRule = $rules[$inputName] ?? '';
                $rules[$inputName] = array_filter(array_merge([$existingRule], $textRules));

                $messages["answers.{$question->id}.max"] = "Текстовый ответ не должен превышать 5000 символов.";
            }
        }


        $request->validate($rules, $messages);


        /** * ❌ Защита от повторного прохождения для гостя */
        if (!Auth::check()) {
            $guestKey = $this->getSurveyCookieKey($survey);

            $cookieValue = request()->cookie($guestKey);

            if ($cookieValue && $cookieValue !== '0' && $cookieValue !== '') {
                abort(403, 'Вы уже проходили этот опрос');
            }
        }

        $duration = 0;

        if (session()->has('survey_start_' . $id)) {
            $startTime = \Carbon\Carbon::parse(session('survey_start_' . $id));
            // Округляем до целых секунд и приводим к int для совместимости с PostgreSQL
            $duration = (int) round(abs(now()->diffInSeconds($startTime)));
            session()->forget('survey_start_' . $id);
        }


        $entry = SurveyEntry::create([
            'survey_id' => $survey->id,
            'user_id' => Auth::check() ? Auth::id() : null,
            'duration'  => $duration
        ]);

        $validQuestionIds = $survey->questions->pluck('id')->toArray();

        if ($request->has('answers')) {
            foreach ($request->answers as $questionId => $answerValue) {


                if (!in_array((int) $questionId, $validQuestionIds, true)) {
                    continue;
                }


                if (is_array($answerValue)) {
                    foreach ($answerValue as $val) {
                        QuestionAnswer::create([
                            'survey_entry_id' => $entry->id,
                            'question_id'     => $questionId,
                            'value'           => $val
                        ]);
                    }
                }
                elseif ($request->hasFile("answers.$questionId")) {
                    $path = $request->file("answers.$questionId")
                        ->store('uploads', 'public');

                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $path
                    ]);
                }

                else {
                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id'     => $questionId,
                        'value'           => $answerValue
                    ]);
                }
            }
        }


        if (Auth::check()) {
            return redirect()->route('surveys.entry', $entry->id)
                ->with('success', 'Ответы сохранены!');
        } else {
            $response = redirect()->route('surveys.index')
                ->with('success', 'Опрос успешно пройден!');

            $cookieName = $this->getSurveyCookieKey($survey);
            $response->withCookie(cookie($cookieName, '1', 525600));

            $completed = json_decode($request->cookie('completed_surveys', '[]'), true);
            if (!in_array($id, $completed)) {
                $completed[] = (int)$id;
                $response->withCookie(cookie()->make('completed_surveys', json_encode($completed), 525600));
            }
            return $response;
        }
    }

    public function mainPage(Request $request)
    {
        $totalSurveysCount = Survey::count();

        $lastMonth = Carbon::now()->subDays(30);

        $topUserIds = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as taken_count'))
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->orderByDesc('taken_count')
            ->limit(5)
            ->pluck('user_id')
            ->toArray();



        $topUsersData = User::whereIn('id', $topUserIds)
            ->get()
            ->keyBy('id');

        $topUsers = [];
        $entryCounts = SurveyEntry::select('user_id', DB::raw('count(distinct survey_id) as count'))
            ->whereIn('user_id', $topUserIds)
            ->where('created_at', '>=', $lastMonth)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        foreach ($topUserIds as $userId) {
            $user = $topUsersData->get($userId);
            if ($user) {
                $count = $entryCounts->get($userId)->count ?? 0;

                $avatarPath = $user->avatar_path
                    ? asset('storage/' . $user->avatar_path)
                    : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&name=' . urlencode($user->name);

                $topUsers[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'is_admin' => $user->is_admin ?? false,
                    'count' => $count,
                    'avatar' => $avatarPath
                ];
            }
        }



        return view('main_page', [
            'totalSurveysCount' => $totalSurveysCount,
            'topUsers' => $topUsers,
        ]);
    }


    public function showEntry($entryId)
    {
        $entry = SurveyEntry::with(['answers.question', 'survey'])->findOrFail($entryId);

        if (Auth::id() !== $entry->user_id && Auth::id() !== $entry->survey->user_id) {
            abort(403);
        }

        return view('surveys.entry', compact('entry'));
    }

    public function results($id)
    {
        $user = Auth::user();
        $survey = Survey::with(['questions.answers', 'entries'])->findOrFail($id);
        $isCreator = (Auth::id() === $survey->user_id);
        $isAdmin = $user->is_admin;


        if (!$isAdmin && !$isCreator) {

            if ($survey->access_type === 'public') {
            }
            elseif ($survey->access_type === 'registered' && Auth::check()) {
            }
            else {
                abort(403, 'Нет доступа к результатам опроса');
            }
        }



        $stats = [];

        $shouldSeeStats = $isCreator || Auth::user()->is_admin;

        if ($shouldSeeStats) {
            $stats['total_entries'] = $survey->entries()->count();

            $totalViews = $survey->views;

            $stats['completion_rate'] =
                $totalViews > 0
                    ? round(($stats['total_entries'] / $totalViews) * 100, 1) . '%'
                    : '0%';

            $rawActivity = $survey->entries()
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
                ->groupBy('date')
                ->pluck('count', 'date')
                ->toArray();


            $startDate = $survey->start_date->startOfDay();


            $latestEntryDate = $rawActivity
                ? \Carbon\Carbon::parse(array_key_last($rawActivity))->endOfDay()
                : $startDate;

            $periodEnd = \Carbon\Carbon::now()->endOfDay();
            if ($latestEntryDate->greaterThan($periodEnd)) {
                $periodEnd = $latestEntryDate;
            }


            $period = \Carbon\CarbonPeriod::create($startDate, '1 day', $periodEnd);


            $stats['activity'] = [];
            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $count = $rawActivity[$dateString] ?? 0;

                $stats['activity'][] = [
                    'date' => $date->format('d.m.Y'),
                    'count' => $count,
                ];
            }


            $stats['activity_labels'] = array_column($stats['activity'], 'date');
            $stats['activity_data'] = array_column($stats['activity'], 'count');

            $stats['peak_dates'] = [];
            $stats['peak_counts'] = [];

            foreach ($period as $date) {
                $dateString = $date->format('Y-m-d');
                $displayDate = $date->format('d.m');

                $stats['peak_dates'][] = $displayDate;
                $stats['peak_counts'][] = $rawActivity[$dateString] ?? 0;
            }

            $avgSeconds = $survey->entries()->avg('duration');
            $stats['avg_time'] = $avgSeconds ? gmdate("i:s", intval($avgSeconds)) : '00:00';
        }


        $chartsData = [];

        foreach ($survey->questions as $question) {

            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            $optionMap = $question->options->pluck('option_text', 'id')->toArray();

            $counts = [];
            $labels = [];

            foreach ($question->options as $option) {
                $counts[$option->id] = 0;
                $labels[$option->id] = $option->option_text;
            }

            $totalSelections = 0;

            foreach ($question->answers as $answer) {
                $optionId = (int) $answer->value;

                if (isset($counts[$optionId])) {
                    $counts[$optionId]++;
                    $totalSelections++;
                }
            }

            $chartLabels = array_values($labels);
            $chartData   = array_values($counts);

            $percent = $totalSelections > 0
                ? array_map(fn($c) => round(($c / $totalSelections) * 100, 1), $chartData)
                : array_fill(0, count($chartData), 0);

            $chartsData[$question->id] = [
                'labels'  => $chartLabels,
                'data'    => $chartData,
                'percent' => $percent,
            ];


        }
        return view('surveys.results', compact(
            'survey',
            'stats',
            'chartsData',
            'isCreator'
        ));

    }
    public function destroy($id)
    {
        $survey = Survey::findOrFail($id);


        if (Auth::id() !== $survey->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'У вас нет прав на удаление этого опроса.');
        }




        foreach ($survey->questions as $question) {
            if ($question->image_path) {
                Storage::disk('public')->delete($question->image_path);
            }
        }


        $fileAnswers = QuestionAnswer::whereHas('question', function ($query) {
            $query->where('type', 'file_upload');
        })
            ->whereIn('survey_entry_id', $survey->entries->pluck('id'))
            ->get();

        foreach ($fileAnswers as $answer) {
            Storage::disk('public')->delete($answer->value);
        }

        $survey->delete();



        return redirect()->back()->with('success', 'Опрос успешно удален');
    }

    public function downloadAnswer($answerId)
    {
        $answer = QuestionAnswer::with('question.survey')->findOrFail($answerId);

        if (Auth::id() !== $answer->question->survey->user_id && !(Auth::user() && Auth::user()->is_admin)) {
            abort(403);
        }

        return Storage::disk('public')->download($answer->value);
    }

    public function export($id, $format)
    {
        $survey = Survey::findOrFail($id);

        if (Auth::id() !== $survey->user_id && !Auth::user()->is_admin) {
            abort(403);
        }

        $fileName = 'results_survey_' . $survey->id;

        switch ($format) {
            case 'csv':
            case 'xlsx':
                return Excel::download(new SurveyFullExport($id), $fileName . '.' . $format);

            case 'pdf':
                $summaryExporter = new SurveySummarySheet($id);
                $pdfData = $summaryExporter->collection();
                $pdf = Pdf::loadView('surveys.export_pdf', [
                    'survey' => $survey,
                    'summaryData' => $pdfData
                ]);
                return $pdf->download($fileName . '.pdf');

            case 'json':
                $data = Survey::with(['questions.answers'])->findOrFail($id);
                return response()->json($data);

            default:
                return redirect()->back();
        }
    }
}
