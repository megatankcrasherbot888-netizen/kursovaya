<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSurveyRequest;
use App\Models\Question;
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

        $query = Survey::query()->where('is_blocked', false);

        if ($isMySurveys) {
            $query->where('user_id', Auth::id());
        } else {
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
            ? SurveyEntry::where('user_id', Auth::id())->pluck('survey_id')->toArray()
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

        $redirect = redirect()->route('surveys.index')->with('success', 'Опрос успешно создан!');

        if ($survey->access_type === 'link') {
            $redirect->with('link', route('surveys.show', $survey));
        }

        return $redirect;
    }

    public function update(StoreSurveyRequest $request, Survey $survey): RedirectResponse
    {
        $this->saveSurvey($request, $survey);

        $targetRoute = Auth::user()->is_admin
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

            // Удаляем исчезнувшие вопросы вместе с их картинками
            $removedQuestions = $survey->questions()->whereNotIn('id', $incomingIds)->get();
            foreach ($removedQuestions as $removed) {
                if ($removed->image_path) {
                    Storage::disk('public')->delete($removed->image_path);
                }
                $removed->delete();
            }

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

                if (in_array($qData['type'], Question::CHOICE_TYPES, true)) {
                    $question->options()->delete();

                    $optionsToCreate = collect($qData['options'] ?? [])
                        ->filter(fn ($text) => is_string($text) && trim($text) !== '')
                        ->map(fn ($text) => ['option_text' => trim($text)])
                        ->values()
                        ->all();

                    if ($optionsToCreate) {
                        $question->options()->createMany($optionsToCreate);
                    }
                } else {
                    $question->options()->delete();
                }
            }

            return $survey;
        });
    }
}
