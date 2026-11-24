<?php

namespace App\Jobs;

use App\Models\Survey;
use App\Services\GigaChatService;
use App\Services\SurveyStatsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GenerateSurveyAiReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries = 1;

    public function __construct(public Survey $survey) {}

    public function handle(SurveyStatsService $statsService, GigaChatService $gigaChat): void
    {
        $this->survey->update([
            'ai_report_status' => 'pending',
            'ai_report_error' => null,
        ]);

        try {
            $messages = [
                [
                    'role' => 'system',
                    'content' => 'Вы — профессиональный аналитик. Проанализируйте предоставленные данные опроса и составьте понятный, красиво структурированный отчет с подробными выводами, пояснениями, рекомендациями и предложениями на основе результатов на русском языке. Используйте списки и выделение важных мест. Помните, что вы анализируете это для создателя данного опроса.',
                ],
                [
                    'role' => 'user',
                    'content' => $this->preparePromptData($statsService),
                ],
            ];

            $aiReportText = $gigaChat->chat($messages, 0.7);

            $this->survey->update([
                'ai_report' => Str::markdown($aiReportText, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
                'ai_report_status' => 'completed',
                'ai_report_error' => null,
            ]);
        } catch (Throwable $e) {
            Log::error('Ошибка генерации ИИ-отчета опроса #' . $this->survey->id, [
                'message' => $e->getMessage(),
            ]);

            $this->survey->update([
                'ai_report_status' => 'failed',
                'ai_report_error' => 'Не удалось сгенерировать отчет: ' . $e->getMessage(),
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Аварийное завершение воркера при генерации ИИ-отчета опроса #' . $this->survey->id, [
            'message' => $exception->getMessage(),
        ]);

        $this->survey->update([
            'ai_report_status' => 'failed',
            'ai_report_error' => 'Превышено время выполнения генерации отчета или произошел сбой воркера.',
        ]);
    }

    private function preparePromptData(SurveyStatsService $statsService): string
    {
        $this->survey->load(['questions.options', 'questions.answers']);

        $totalEntries = $this->survey->entries()->count();
        $lines = [
            "Название опроса: {$this->survey->title}",
            "Всего участников (прохождений): {$totalEntries}",
            '',
            'Вопросы и результаты:',
        ];

        foreach ($this->survey->questions as $index => $question) {
            $num = $index + 1;
            $lines[] = '';
            $lines[] = "{$num}. Вопрос: \"{$question->title}\" (Тип: {$question->type})";

            if ($question->isChoice()) {
                $summary = $statsService->getQuestionChoiceSummary($question);
                foreach ($summary['counts'] as $optionText => $count) {
                    $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                    $lines[] = "   - \"{$optionText}\": {$count} чел. ({$percent}%)";
                }
            } elseif ($question->type === 'file_upload') {
                $count = $question->answers->whereNotNull('value')->count();
                $lines[] = "   - Загружено файлов: {$count} шт.";
            } else {
                $textAnswers = $question->answers->pluck('value')->filter()->values();

                if ($textAnswers->isEmpty()) {
                    $lines[] = '   - Ответы отсутствуют.';
                } else {
                    $lines[] = "   - Текстовые ответы пользователей ({$textAnswers->count()} шт.):";
                    foreach ($textAnswers->take(20) as $ans) {
                        $lines[] = "     • \"{$ans}\"";
                    }
                }
            }
        }

        return implode("\n", $lines);
    }
}
