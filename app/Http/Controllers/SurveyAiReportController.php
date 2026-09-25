<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Jobs\GenerateSurveyAiReportJob;
use Illuminate\Http\JsonResponse;

class SurveyAiReportController extends Controller
{
    /**
     * Запуск джобы сгенерировать отчет
     */
    public function generate(Survey $survey): JsonResponse
    {
        if ($survey->isReportPending()) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Отчет уже находится в процессе генерации.'
            ]);
        }

        // 1. Ставим джобу в очередь
        GenerateSurveyAiReportJob::dispatch($survey);

        // 2. Страховка: заставляем сервер отработать очередь в фоновом потоке ОС
        if (function_exists('exec')) {
            $artisanPath = base_path('artisan');
            exec("php {$artisanPath} queue:work --stop-when-empty > /dev/null 2>&1 &");
        }

        return response()->json([
            'status' => 'pending',
            'message' => 'Запрос принят. Отчет генерируется...'
        ]);
    }

    /**
     * Проверка статуса (Polling)
     */
    public function status(Survey $survey): JsonResponse
    {
        return response()->json([
            'status' => $survey->ai_report_status ?? 'idle',
            'report' => $survey->ai_report,
            'error'  => $survey->ai_report_error,
        ]);
    }
}
