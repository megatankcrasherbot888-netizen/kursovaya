<?php

namespace App\Http\Controllers;

use App\Exports\SurveyFullExport;
use App\Exports\SurveySummarySheet;
use App\Models\QuestionAnswer;
use App\Models\Survey;
use App\Services\SurveyStatsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyResultsController extends Controller
{
    public function show(Survey $survey, SurveyStatsService $statsService): View
    {
        $user = Auth::user();
        $isCreator = Auth::id() === $survey->user_id;
        $canManage = $survey->canBeManagedBy($user);
        $hasProAccess = $canManage && ($user?->hasPro() ?? false);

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

        if ($canManage) {
            $survey->load(['user', 'questions.options', 'questions.answers.surveyEntry.user']);
        } else {
            $survey->load([
                'user',
                'questions' => fn ($q) => $q
                    ->whereIn('type', \App\Models\Question::CHOICE_TYPES)
                    ->orderBy('order')
                    ->with(['options', 'answers']),
            ]);
        }

        if ($hasProAccess) {
            $stats = $statsService->buildSurveyAnalytics($survey);
        } elseif ($canManage) {
            $stats = [
                'total_entries' => $survey->entries()->count(),
            ];
        } else {
            $stats = [];
        }

        $chartsData = $statsService->buildChartsData($survey);

        $entries = $hasProAccess
            ? $survey->entries()->with('user')->withCount('answers')->latest()->paginate(10, ['*'], 'entries_page')->withQueryString()
            : null;

        return view('surveys.results', compact('survey', 'stats', 'chartsData', 'isCreator', 'hasProAccess', 'entries', 'canManage'));
    }

    public function export(Survey $survey, string $format): BinaryFileResponse|JsonResponse|RedirectResponse|\Illuminate\Http\Response
    {
        abort_unless($survey->canBeManagedBy(Auth::user()), 403);
        abort_unless(Auth::user()->hasPro(), 403, 'Экспорт результатов доступен по подписке SurveyHub Pro.');

        $fileName = 'results_survey_' . $survey->id;

        return match ($format) {
            'csv', 'xlsx' => Excel::download(new SurveyFullExport($survey->id), "{$fileName}.{$format}"),
            'pdf' => Pdf::loadView('surveys.export_pdf', [
                'survey' => $survey,
                'summaryData' => (new SurveySummarySheet($survey->id))->collection(),
            ])->download("{$fileName}.pdf"),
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
