<?php

namespace App\Http\Controllers;

use App\Exports\SurveyFullExport;
use App\Models\QuestionAnswer;
use App\Models\Survey;
use App\Models\User;
use App\Services\SurveyStatsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyResultsController extends Controller
{
    private function authorizeResultsAccess(Survey $survey, ?User $user): bool
    {
        $canManage = $survey->canBeManagedBy($user);

        if ($survey->is_blocked && !$canManage) {
            abort(403, 'Этот опрос заблокирован администратором.');
        }

        if (!$canManage) {
            if ($user === null) {
                if ($survey->access_type !== 'public') {
                    abort(403, 'Нет доступа к результатам опроса.');
                }
            } else {
                if (!in_array($survey->access_type, ['public', 'registered'], true)) {
                    abort(403, 'Нет доступа к результатам опроса.');
                }
            }
        }

        return $canManage;
    }

    private function loadSurveyForResults(Survey $survey, bool $canManage): void
    {
        if ($canManage) {
            $survey->load(['user', 'questions.options', 'questions.answers.surveyEntry.user']);
        } else {
            $survey->load([
                'user',
                'questions' => fn ($q) => $q
                    ->whereIn('type', \App\Models\Question::PUBLIC_STATS_TYPES)
                    ->orderBy('order')
                    ->with(['options', 'answers']),
            ]);
        }
    }

    public function show(Survey $survey, Request $request, SurveyStatsService $statsService): View
    {
        $user = Auth::user();
        $isCreator = Auth::id() === $survey->user_id;
        $canManage = $this->authorizeResultsAccess($survey, $user);
        $hasProAccess = $canManage && ($user?->hasPro() ?? false);

        $this->loadSurveyForResults($survey, $canManage);

        $segment = 'all';
        $filterQuestionId = null;
        $filterValue = null;
        $entryIds = null;
        $filterableQuestions = [];
        $isFilterActive = false;

        if ($hasProAccess) {
            $requestedSegment = (string) $request->query('segment', 'all');
            $segment = in_array($requestedSegment, ['all', 'authorized', 'guest', 'verified'], true)
                ? $requestedSegment
                : 'all';
            $filterQuestionId = $request->integer('filter_q') ?: null;
            $filterValue = $request->filled('filter_val') ? (string) $request->query('filter_val') : null;

            $entryIds = $statsService->resolveFilteredEntryIds($survey, $segment, $filterQuestionId, $filterValue);
            $isFilterActive = $entryIds !== null;

            $stats = $statsService->buildSurveyAnalytics($survey, $entryIds);
            $chartsData = $statsService->buildChartsData($survey, $entryIds);

            if ($entryIds !== null) {
                $entryMap = array_flip($entryIds);
                foreach ($survey->questions as $question) {
                    $question->setRelation(
                        'answers',
                        $question->answers->filter(fn ($a) => isset($entryMap[(int) $a->survey_entry_id]))->values()
                    );
                }
            }

            $filterableQuestions = $survey->questions
                ->filter(fn ($q) => $q->isChoice() || $q->isRating())
                ->values()
                ->map(function ($q) {
                    $options = $q->isRating()
                        ? collect(range(1, 10))->map(fn ($n) => [
                            'value' => (string) $n,
                            'label' => "Оценка {$n}",
                        ])->all()
                        : $q->options->map(fn ($o) => [
                            'value' => (string) $o->id,
                            'label' => $o->option_text,
                        ])->values()->all();

                    return [
                        'id' => $q->id,
                        'title' => $q->title,
                        'options' => $options,
                    ];
                })
                ->all();

            $entries = $survey->entries()
                ->when($entryIds !== null, fn ($q) => $q->whereIn('id', $entryIds))
                ->with('user')
                ->withCount('answers')
                ->latest()
                ->paginate(10, ['*'], 'entries_page')
                ->withQueryString();

            $latestEntryId = $survey->entries()
                ->when($entryIds !== null, fn ($q) => $q->whereIn('id', $entryIds))
                ->max('id');
        } else {
            $stats = $canManage ? ['total_entries' => $survey->entries()->count()] : [];
            $chartsData = $statsService->buildChartsData($survey);
            $entries = null;
            $latestEntryId = $survey->entries()->max('id');
        }

        $latestEntryId = $latestEntryId ? (int) $latestEntryId : null;

        return view('surveys.results', compact(
            'survey',
            'stats',
            'chartsData',
            'isCreator',
            'hasProAccess',
            'entries',
            'canManage',
            'segment',
            'filterQuestionId',
            'filterValue',
            'filterableQuestions',
            'isFilterActive',
            'latestEntryId'
        ));
    }

    public function liveData(Survey $survey, Request $request, SurveyStatsService $statsService): JsonResponse
    {
        $user = Auth::user();
        $canManage = $this->authorizeResultsAccess($survey, $user);
        $hasProAccess = $canManage && ($user?->hasPro() ?? false);

        $this->loadSurveyForResults($survey, $canManage);

        if ($hasProAccess) {
            $requestedSegment = (string) $request->query('segment', 'all');
            $segment = in_array($requestedSegment, ['all', 'authorized', 'guest', 'verified'], true)
                ? $requestedSegment
                : 'all';
            $filterQuestionId = $request->integer('filter_q') ?: null;
            $filterValue = $request->filled('filter_val') ? (string) $request->query('filter_val') : null;

            $entryIds = $statsService->resolveFilteredEntryIds($survey, $segment, $filterQuestionId, $filterValue);
            $stats = $statsService->buildSurveyAnalytics($survey, $entryIds);
            $chartsData = $statsService->buildChartsData($survey, $entryIds);
            $totalEntries = (int) ($stats['total_entries'] ?? 0);
            $unfilteredTotalEntries = (int) ($stats['unfiltered_total_entries'] ?? $totalEntries);
            $latestEntryId = $survey->entries()
                ->when($entryIds !== null, fn ($q) => $q->whereIn('id', $entryIds))
                ->max('id');
        } else {
            $unfilteredTotalEntries = $survey->entries()->count();
            $totalEntries = $unfilteredTotalEntries;
            $latestEntryId = $survey->entries()->max('id');
            $stats = $canManage ? ['total_entries' => $totalEntries] : [];
            $chartsData = $statsService->buildChartsData($survey);
        }

        return response()->json([
            'total_entries' => $totalEntries,
            'unfiltered_total_entries' => $unfilteredTotalEntries,
            'latest_entry_id' => $latestEntryId ? (int) $latestEntryId : null,
            'stats' => $stats,
            'chartsData' => $chartsData,
            'updated_at' => Carbon::now(config('app.timezone'))->format('H:i:s'),
        ]);
    }

    public function export(Survey $survey, string $format, SurveyStatsService $statsService): BinaryFileResponse|JsonResponse|RedirectResponse|\Illuminate\Http\Response
    {
        abort_unless($survey->canBeManagedBy(Auth::user()), 403);
        abort_unless(Auth::user()->hasPro(), 403, 'Экспорт результатов доступен по подписке SurveyHub Pro.');

        $fileName = 'results_survey_' . $survey->id;

        if ($format === 'pdf') {
            $survey->load(['user', 'questions.options', 'questions.answers.surveyEntry.user']);

            return Pdf::loadView('surveys.export_pdf', [
                'survey' => $survey,
                'stats' => $statsService->buildSurveyAnalytics($survey),
                'chartsData' => $statsService->buildChartsData($survey),
                'generatedAt' => Carbon::now(config('app.timezone'))->format('d.m.Y H:i'),
            ])->download("{$fileName}.pdf");
        }

        return match ($format) {
            'csv', 'xlsx' => Excel::download(new SurveyFullExport($survey->id), "{$fileName}.{$format}"),
            'json' => response()->json($survey->load('questions.answers')),
            default => redirect()->back(),
        };
    }

    public function downloadAnswer(QuestionAnswer $answer): StreamedResponse
    {
        $answer->load('question.survey');

        abort_unless($answer->question->survey->canBeManagedBy(Auth::user()), 403);

        $disk = Storage::disk('public');
        abort_unless($answer->value && $disk->exists($answer->value), 404, 'Файл не найден.');

        return $disk->download($answer->value);
    }
}
