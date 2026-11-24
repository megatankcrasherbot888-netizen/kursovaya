<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateSurveyAiReportJob;
use App\Models\Survey;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class SurveyAiReportController extends Controller
{
    public function generate(Survey $survey): JsonResponse
    {
        abort_unless($survey->canBeManagedBy(Auth::user()), 403, 'Нет прав доступа к ИИ-отчету.');

        if (!Auth::user()->hasPro()) {
            return response()->json([
                'status' => 'failed',
                'message' => 'ИИ-аналитика GigaChat доступна по подписке SurveyHub Pro.',
            ], 403);
        }

        if ($survey->isReportPending() && $survey->updated_at && $survey->updated_at->gt(now()->subMinutes(3))) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Отчет уже находится в процессе генерации.',
            ]);
        }

        $survey->update([
            'ai_report_status' => 'pending',
            'ai_report_error' => null,
        ]);

        GenerateSurveyAiReportJob::dispatch($survey);

        $survey->refresh();

        $message = match ($survey->ai_report_status) {
            'completed' => 'Отчет успешно сформирован.',
            'failed' => $survey->ai_report_error ?? 'Ошибка при формировании отчета.',
            default => 'Запрос принят. Отчет генерируется...',
        };

        return response()->json([
            'status' => $survey->ai_report_status ?? 'pending',
            'report' => $survey->ai_report,
            'error' => $survey->ai_report_error,
            'message' => $message,
        ]);
    }

    public function status(Survey $survey): JsonResponse
    {
        abort_unless($survey->canBeManagedBy(Auth::user()), 403, 'Нет прав доступа к ИИ-отчету.');
        abort_unless(Auth::user()->hasPro(), 403, 'ИИ-аналитика GigaChat доступна по подписке SurveyHub Pro.');

        return response()->json([
            'status' => $survey->ai_report_status ?? 'idle',
            'report' => $survey->ai_report,
            'error' => $survey->ai_report_error,
        ]);
    }
}
