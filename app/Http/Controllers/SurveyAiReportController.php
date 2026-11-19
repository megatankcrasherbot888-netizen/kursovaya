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

        if ($survey->isReportPending()) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Отчет уже находится в процессе генерации.',
            ]);
        }

        GenerateSurveyAiReportJob::dispatch($survey);

        return response()->json([
            'status' => 'pending',
            'message' => 'Запрос принят. Отчет генерируется...',
        ]);
    }

    public function status(Survey $survey): JsonResponse
    {
        abort_unless($survey->canBeManagedBy(Auth::user()), 403, 'Нет прав доступа к ИИ-отчету.');

        return response()->json([
            'status' => $survey->ai_report_status ?? 'idle',
            'report' => $survey->ai_report,
            'error' => $survey->ai_report_error,
        ]);
    }
}
