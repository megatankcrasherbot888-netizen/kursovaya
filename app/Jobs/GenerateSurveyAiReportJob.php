<?php

namespace App\Jobs;

use App\Models\Survey;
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

    public function __construct(
        public Survey $survey
    ) {}

    public function handle(): void
    {
        $this->survey->update([
            'ai_report_status' => 'pending',
            'ai_report_error' => null,
        ]);

        try {
            $promptData = $this->preparePromptData();

            $apiKey = config('services.openrouter.api_key');
            $model = config('services.openrouter.model');
            $apiUrl = config('services.openrouter.url');

            if (!$apiKey) {
                throw new \Exception('API ключ OpenRouter не настроен.');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'HTTP-Referer'  => config('app.url'),
                'X-Title'       => config('app.name'),
                'Content-Type'  => 'application/json',
            ])
                ->timeout(120)
                ->post($apiUrl, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Вы — профессиональный аналитик. Проанализируйте предоставленные данные опроса и составьте понятный, красиво структурированный отчет на русском языке. Используйте списки и выделение важных мест. Помните что вы анализируете это для создателя этого проанализированного опроса'
                        ],
                        [
                            'role' => 'user',
                            'content' => $promptData
                        ]
                    ],
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                $errorResponseBody = $response->json();
                $errorMessage = $errorResponseBody['error']['message']
                    ?? $errorResponseBody['message']
                    ?? 'HTTP Error ' . $response->status();

                throw new \Exception('OpenRouter API error: ' . $errorMessage);
            }

            $responseData = $response->json();
            $aiReportText = $responseData['choices'][0]['message']['content'] ?? null;

            if (!$aiReportText) {
                throw new \Exception('Получен пустой ответ от сервиса OpenRouter.');
            }

            // Преобразуем Markdown от ИИ в красивый HTML
            $htmlReport = Str::markdown($aiReportText);

            $this->survey->update([
                'ai_report' => $htmlReport,
                'ai_report_status' => 'completed',
                'ai_report_error' => null,
            ]);

        } catch (Throwable $e) {
            Log::error('Ошибка генерации ИИ-отчета опроса #' . $this->survey->id, [
                'message' => $e->getMessage(),
            ]);

            $this->survey->update([
                'ai_report_status' => 'failed',
                'ai_report_error'  => 'Не удалось сгенерировать отчет: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Корректный сбор данных опроса для ИИ
     */
    private function preparePromptData(): string
    {
        // Загружаем вопросы, варианты и ответы
        $this->survey->load(['questions.options', 'questions.answers']);

        $totalEntries = $this->survey->entries()->count();

        $prompt = "Название опроса: {$this->survey->title}\n";
        $prompt .= "Всего участников (прохождений): {$totalEntries}\n\n";
        $prompt .= "Вопросы и результаты:\n";

        foreach ($this->survey->questions as $index => $question) {
            $num = $index + 1;
            $prompt .= "\n{$num}. Вопрос: \"{$question->title}\" (Тип: {$question->type})\n";

            // Выбор из вариантов (single_choice, multiple_choice, dropdown)
            if (in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {

                if ($question->options && $question->options->isNotEmpty()) {
                    foreach ($question->options as $option) {
                        // Определяем текст варианта из доступных полей в БД
                        $optionText = $option->text
                            ?? $option->title
                            ?? $option->label
                            ?? $option->value
                            ?? $option->option_text
                            ?? ('Вариант #' . $option->id);

                        // Считаем количество ответов на этот вариант
                        $count = $question->answers->filter(function($ans) use ($option, $optionText) {
                            // Проверка по ID варианта
                            if (isset($ans->question_option_id) && $ans->question_option_id == $option->id) return true;
                            if (isset($ans->option_id) && $ans->option_id == $option->id) return true;

                            // Проверка по тексту или значению
                            $ansVal = $ans->value ?? $ans->answer ?? $ans->answer_value ?? null;
                            if ($ansVal == $optionText || $ansVal == $option->id) return true;

                            return false;
                        })->count();

                        $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                        $prompt .= "   - \"{$optionText}\": {$count} чел. ({$percent}%)\n";
                    }
                } else {
                    // Если нет таблицы options, группируем все ответы по фактическим значениям
                    $grouped = $question->answers->groupBy(function($ans) {
                        return $ans->value ?? $ans->answer ?? $ans->answer_value ?? 'Неуказан';
                    });

                    foreach ($grouped as $val => $answersGroup) {
                        $count = $answersGroup->count();
                        $percent = $totalEntries > 0 ? round(($count / $totalEntries) * 100, 1) : 0;
                        $prompt .= "   - \"{$val}\": {$count} чел. ({$percent}%)\n";
                    }
                }

            } else {
                // Текстовые ответы
                $textAnswers = $question->answers->map(function($ans) {
                    return $ans->value ?? $ans->answer ?? $ans->answer_value;
                })->filter()->values();

                if ($textAnswers->isNotEmpty()) {
                    $prompt .= "   - Текстовые ответы пользователей (" . $textAnswers->count() . " шт.):\n";
                    foreach ($textAnswers->take(20) as $ans) {
                        $prompt .= "     • \"{$ans}\"\n";
                    }
                } else {
                    $prompt .= "   - Ответы отсутствуют.\n";
                }
            }
        }

        return $prompt;
    }
}
