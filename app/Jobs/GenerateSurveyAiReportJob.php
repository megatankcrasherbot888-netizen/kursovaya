<?php

namespace App\Jobs;

use App\Models\Survey;
use App\Services\SurveyStatsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GenerateSurveyAiReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public Survey $survey) {}

    public function handle(SurveyStatsService $statsService): void
    {
        $this->survey->update([
            'ai_report_status' => 'pending',
            'ai_report_error' => null,
        ]);

        try {
            $apiKey = config('services.openrouter.api_key');
            $model = config('services.openrouter.model');
            $apiUrl = config('services.openrouter.url');

            if (!$apiKey) {
                throw new \RuntimeException('API ключ OpenRouter не настроен.');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'HTTP-Referer' => config('app.url'),
                'X-Title' => config('app.name'),
                'Content-Type' => 'application/json',
            ])
                ->timeout(120)
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Вы — профессиональный аналитик. Проанализируйте предоставленные данные опроса и составьте понятный, красиво структурированный отчет на русском языке. Используйте списки и выделение важных мест. Помните, что вы анализируете это для создателя данного опроса.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $this->preparePromptData($statsService),
                        ],
                    ],
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                $body = $response->json();
                $errorMessage = $body['error']['message']
                    ?? $body['message']
                    ?? 'HTTP Error ' . $response->status();

                throw new \RuntimeException('OpenRouter API error: ' . $errorMessage);
            }

            $aiReportText = $response->json('choices.0.message.content');

            if (!$aiReportText) {
                throw new \RuntimeException('Получен пустой ответ от сервиса OpenRouter.');
            }

            $this->survey->update([
                'ai_report' => Str::markdown($aiReportText),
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
