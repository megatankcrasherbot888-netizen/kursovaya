<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSurveyRequest;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Survey;
use App\Models\SurveyEntry;
use App\Services\SurveyStatsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SurveyController extends Controller
{
    public function index(Request $request, SurveyStatsService $statsService): View
    {
        $isMySurveys = $request->has('my');

        if ($isMySurveys && !Auth::check()) {
            abort(403, 'Нужно авторизоваться');
        }

        $query = Survey::query();

        if ($isMySurveys) {
            $query->where('user_id', Auth::id());
        } else {
            $query->where('is_blocked', false);

            if (Auth::check()) {
                $query->where('user_id', '!=', Auth::id())
                    ->whereIn('access_type', ['public', 'registered']);
            } else {
                $query->where('access_type', 'public');
            }

            $query->available();
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->string('search')->trim() . '%');
        }

        $this->applyDateFilter($query, $request->input('filter'));

        $sortDirection = $request->input('sort') === 'old' ? 'asc' : 'desc';
        $surveys = $query->orderBy('created_at', $sortDirection)
            ->paginate(6)
            ->withQueryString();

        $completedSurveyIds = Auth::check()
            ? SurveyEntry::where('user_id', Auth::id())->distinct()->pluck('survey_id')->toArray()
            : json_decode((string) $request->cookie('completed_surveys', '[]'), true);

        return view('surveys.index', [
            'surveys' => $surveys,
            'topUsers' => $statsService->getTopUsers(),
            'completedSurveyIds' => is_array($completedSurveyIds) ? $completedSurveyIds : [],
        ]);
    }

    public function create(Request $request): View
    {
        $survey = null;

        if ($request->filled('edit')) {
            $survey = Survey::with('questions.options')->findOrFail($request->query('edit'));

            abort_unless(
                $survey->canBeManagedBy(Auth::user()),
                403,
                'У вас нет прав для редактирования этого опроса.'
            );
        }

        return view('surveys.create', compact('survey'));
    }

    public function store(StoreSurveyRequest $request): RedirectResponse
    {
        $survey = $this->saveSurvey($request);

        $redirect = redirect()->route('surveys.index', ['my' => 1])->with('success', 'Опрос успешно создан!');

        if ($survey->access_type === 'link') {
            $redirect->with('link', route('surveys.show', $survey))
                ->with('link_title', $survey->title)
                ->with('link_id', $survey->id);
        }

        return $redirect;
    }

    public function update(StoreSurveyRequest $request, Survey $survey): RedirectResponse
    {
        $this->saveSurvey($request, $survey);

        $targetRoute = (Auth::user()->is_admin && $request->input('from') === 'admin')
            ? route('admin.surveys')
            : route('surveys.index', ['my' => 1]);

        return redirect($targetRoute)->with('success', 'Опрос успешно обновлен!');
    }

    public function destroy(Survey $survey): RedirectResponse
    {
        abort_unless(
            $survey->canBeManagedBy(Auth::user()),
            403,
            'У вас нет прав на удаление этого опроса.'
        );

        $survey->delete();

        return redirect()->back()->with('success', 'Опрос успешно удален');
    }

    public function getLink(Survey $survey): JsonResponse
    {
        if (!$survey->canBeManagedBy(Auth::user())) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json([
            'link' => route('surveys.show', $survey),
        ]);
    }

    private function applyDateFilter($query, ?string $filter): void
    {
        match ($filter) {
            'today' => $query->whereDate('created_at', Carbon::today()),
            'yesterday' => $query->whereDate('created_at', Carbon::yesterday()),
            'week' => $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]),
            'month' => $query->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year),
            'year' => $query->whereYear('created_at', Carbon::now()->year),
            default => null,
        };
    }

    private function saveSurvey(StoreSurveyRequest $request, ?Survey $survey = null): Survey
    {
        return DB::transaction(function () use ($request, $survey) {
            $attributes = [
                'title' => $request->input('title'),
                'survey_type' => $request->input('survey_type', 'linear'),
                'access_type' => $request->input('access_type'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->boolean('is_infinite') ? null : $request->input('end_date'),
                'is_infinite' => $request->boolean('is_infinite'),
            ];

            if ($survey && $survey->exists) {
                $survey->update($attributes);
            } else {
                $survey = Survey::create($attributes + ['user_id' => Auth::id()]);
            }

            $questionsData = $request->input('questions', []);
            $incomingIds = collect($questionsData)->pluck('id')->filter()->all();

            // Удаляем исчезнувшие вопросы вместе с их картинками и загруженными файлами ответов
            $removedQuestions = $survey->questions()->whereNotIn('id', $incomingIds)->get();
            foreach ($removedQuestions as $removed) {
                if ($removed->image_path) {
                    Storage::disk('public')->delete($removed->image_path);
                }
                if ($removed->type === 'file_upload') {
                    foreach ($removed->answers()->get() as $ans) {
                        if ($ans->value) {
                            Storage::disk('public')->delete($ans->value);
                        }
                    }
                }
                $removed->delete();
            }

            $formKeyToQuestionId = [];
            $questionOrderMap = [];
            $questionTargets = [];
            $optionTargets = [];
            $createdUpdatedQuestions = [];

            $order = 0;
            foreach ($questionsData as $key => $qData) {
                $question = isset($qData['id'])
                    ? $survey->questions()->find($qData['id'])
                    : null;

                $saveData = [
                    'title' => $qData['title'],
                    'type' => $qData['type'],
                    'is_required' => isset($qData['is_required']),
                    'order' => $order++,
                ];

                $shouldDeleteImage = ($qData['image_deleted'] ?? '0') === '1';

                if ($shouldDeleteImage) {
                    if ($question?->image_path) {
                        Storage::disk('public')->delete($question->image_path);
                    }
                    $saveData['image_path'] = null;
                } elseif ($request->hasFile("questions.$key.image")) {
                    if ($question?->image_path) {
                        Storage::disk('public')->delete($question->image_path);
                    }
                    $saveData['image_path'] = $request->file("questions.$key.image")
                        ->store('question_images', 'public');
                } elseif (!$question) {
                    $saveData['image_path'] = null;
                }

                if ($question) {
                    $question->update($saveData);
                } else {
                    $question = $survey->questions()->create($saveData);
                }

                $formKeyToQuestionId[(string) $key] = $question->id;
                $formKeyToQuestionId[(string) $question->id] = $question->id;
                $questionOrderMap[$question->id] = $question->order;
                $questionTargets[$question->id] = (string) ($qData['next_target'] ?? '');
                $createdUpdatedQuestions[] = $question;

                if (in_array($qData['type'], Question::CHOICE_TYPES, true)) {
                    $existingOptions = $question->options()->get()->keyBy('id');
                    $keptOptionIds = [];

                    $incomingOptions = $qData['options'] ?? [];
                    foreach ($incomingOptions as $opt) {
                        $optId = is_array($opt) ? ($opt['id'] ?? null) : null;
                        $text = is_array($opt) ? ($opt['text'] ?? ($opt['option_text'] ?? '')) : (string) $opt;
                        $text = trim((string) $text);

                        if ($text === '') {
                            continue;
                        }

                        if ($optId && isset($existingOptions[$optId])) {
                            $existingOptions[$optId]->update(['option_text' => $text]);
                            $savedOption = $existingOptions[$optId];
                            $keptOptionIds[] = (int) $optId;
                        } else {
                            $savedOption = $question->options()->create(['option_text' => $text]);
                            $keptOptionIds[] = (int) $savedOption->id;
                        }

                        $optionTargets[$savedOption->id] = (string) (is_array($opt) ? ($opt['next_target'] ?? '') : '');
                    }

                    $removedOptions = $existingOptions->except($keptOptionIds);
                    if ($removedOptions->isNotEmpty()) {
                        $answers = $question->answers()->get();
                        foreach ($removedOptions as $removedOption) {
                            foreach ($answers as $answer) {
                                if ($answer->value === (string) $removedOption->id) {
                                    $answer->update(['value' => $removedOption->option_text]);
                                }
                            }
                            $removedOption->delete();
                        }
                    }
                } else {
                    $existingOptions = $question->options()->get();
                    if ($existingOptions->isNotEmpty()) {
                        $answers = $question->answers()->get();
                        if ($answers->isNotEmpty()) {
                            foreach ($existingOptions as $opt) {
                                foreach ($answers as $answer) {
                                    if ($answer->value === (string) $opt->id) {
                                        $answer->update(['value' => $opt->option_text]);
                                    }
                                }
                            }
                        }
                        $question->options()->delete();
                    }
                }
            }

            // Проход 2: Сохранение переходов
            if ($survey->isBranched()) {
                foreach ($createdUpdatedQuestions as $question) {
                    $target = $questionTargets[$question->id] ?? '';
                    if ($target === 'end') {
                        $question->update(['ends_survey' => true, 'next_question_id' => null]);
                    } elseif ($target === '' || $target === 'next') {
                        $question->update(['ends_survey' => false, 'next_question_id' => null]);
                    } else {
                        $targetId = $formKeyToQuestionId[$target] ?? null;
                        if ($targetId && isset($questionOrderMap[$targetId]) && $questionOrderMap[$targetId] > $questionOrderMap[$question->id]) {
                            $question->update(['ends_survey' => false, 'next_question_id' => $targetId]);
                        } else {
                            $question->update(['ends_survey' => false, 'next_question_id' => null]);
                        }
                    }

                    if (in_array($question->type, Question::CHOICE_TYPES, true)) {
                        foreach ($question->options()->get() as $option) {
                            $optTarget = $optionTargets[$option->id] ?? '';
                            if ($optTarget === 'end') {
                                $option->update(['ends_survey' => true, 'next_question_id' => null]);
                            } elseif ($optTarget === '' || $optTarget === 'next') {
                                $option->update(['ends_survey' => false, 'next_question_id' => null]);
                            } else {
                                $targetId = $formKeyToQuestionId[$optTarget] ?? null;
                                if ($targetId && isset($questionOrderMap[$targetId]) && $questionOrderMap[$targetId] > $questionOrderMap[$question->id]) {
                                    $option->update(['ends_survey' => false, 'next_question_id' => $targetId]);
                                } else {
                                    $option->update(['ends_survey' => false, 'next_question_id' => null]);
                                }
                            }
                        }
                    }
                }
            } else {
                $surveyQuestionIds = $survey->questions()->pluck('id');
                Question::whereIn('id', $surveyQuestionIds)->update(['next_question_id' => null, 'ends_survey' => false]);
                QuestionOption::whereIn('question_id', $surveyQuestionIds)->update(['next_question_id' => null, 'ends_survey' => false]);
            }

            return $survey;
        });
    }
}
