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
            $systemPrompt = implode("\n", [
                'Вы — старший продуктовый и UX-аналитик. Составьте подробный, глубокий, хорошо структурированный аналитический отчёт по результатам опроса на русском языке в формате Markdown.',
                'Обязательно используйте следующие разделы (именно с такими заголовками):',
                '## Ключевые выводы',
                '## Поведение и вовлечённость аудитории',
                '## Детальный разбор вопросов и оценок',
                '## Анализ текстовых ответов',
                '## Практические рекомендации',
                '',
                'Правила:',
                '- В разделе «Поведение и вовлечённость аудитории» разберите доходимость, время заполнения (среднее, медиану, корзины), пики по времени суток, качество трафика (авторизованные/гости/верифицированные) и воронку веток, если она есть.',
                '- В разделе «Детальный разбор вопросов и оценок» проанализируйте распределения ответов, средний балл, медиану и NPS.',
                '- В разделе «Анализ текстовых ответов» сгруппируйте темы, частые пожелания и болевые точки пользователей (если текстовых ответов нет — кратко укажите это).',
                '- В разделе «Практические рекомендации» дайте конкретные, применимые шаги для автора опроса.',
                '- Опирайтесь строго на переданные цифры, без воды и выдумок.',
            ]);

            $messages = [
                [
                    'role' => 'system',
                    'content' => $systemPrompt,
                ],
                [
                    'role' => 'user',
                    'content' => $this->preparePromptData($statsService),
                ],
            ];

            $aiReportText = $gigaChat->chat($messages, 0.55);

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

        $analytics = $statsService->buildSurveyAnalytics($this->survey);
        $totalEntries = (int) ($analytics['total_entries'] ?? 0);
        $surveyTypeLabel = $this->survey->isBranched() ? 'с ветвлением' : 'линейный';

        $lines = [
            "Название опроса: {$this->survey->title}",
            "Тип опроса: {$surveyTypeLabel}",
            "Всего участников (прохождений): {$totalEntries}",
            "Просмотров страницы опроса: " . ((int) $this->survey->views),
            "Доходимость: " . ($analytics['completion_rate'] ?? '0%'),
            '',
            'Время прохождения:',
            "- Среднее: {$analytics['avg_time']}, Медиана: {$analytics['median_time']}, Мин: {$analytics['min_time']}, Макс: {$analytics['max_time']}",
            '- Распределение по длительности:',
        ];

        $durLabels = $analytics['duration_buckets_labels'] ?? [];
        $durData = $analytics['duration_buckets_data'] ?? [];
        foreach ($durLabels as $idx => $label) {
            $cnt = (int) ($durData[$idx] ?? 0);
            $pct = $totalEntries > 0 ? round(($cnt / $totalEntries) * 100, 1) : 0;
            $lines[] = "  * {$label}: {$cnt} анкет ({$pct}%)";
        }

        $lines[] = '';
        $lines[] = 'Аудитория и качество трафика:';
        $lines[] = "- Авторизованные: {$analytics['authorized_entries']} ({$analytics['authorized_percent']}%)";
        $lines[] = "- Гости: {$analytics['guest_entries']}";
        $lines[] = "- Верифицированные (≥ 5 сек): {$analytics['verified_entries']}";

        $lines[] = '';
        $lines[] = "Активность по времени суток (пиковый период: {$analytics['peak_time_of_day']}):";
        $todLabels = $analytics['time_of_day_labels'] ?? [];
        $todData = $analytics['time_of_day_data'] ?? [];
        foreach ($todLabels as $idx => $label) {
            $cnt = (int) ($todData[$idx] ?? 0);
            $pct = $totalEntries > 0 ? round(($cnt / $totalEntries) * 100, 1) : 0;
            $lines[] = "  * {$label}: {$cnt} ({$pct}%)";
        }

        if ($this->survey->isBranched() && !empty($analytics['branch_funnel'])) {
            $lines[] = '';
            $lines[] = 'Воронка прохождения веток:';
            foreach ($analytics['branch_funnel'] as $step) {
                $lines[] = "  * Вопрос {$step['number']} (\"{$step['title']}\"): дошли {$step['reached_count']} чел. ({$step['reached_percent']}%)";
            }
        }

        $lines[] = '';
        $lines[] = 'Вопросы и результаты:';

        foreach ($this->survey->questions as $index => $question) {
            $num = $index + 1;
            $lines[] = '';
            $lines[] = "{$num}. Вопрос: \"{$question->title}\" (Тип: {$question->type})";

            if ($question->isChoice()) {
                $summary = $statsService->getQuestionChoiceSummary($question);
                $qTotal = (int) ($summary['total'] ?? 0);
                foreach ($summary['counts'] as $optionText => $count) {
                    $percent = $qTotal > 0 ? round(($count / $qTotal) * 100, 1) : 0;
                    $lines[] = "   - \"{$optionText}\": {$count} чел. ({$percent}%)";
                }
            } elseif ($question->isRating()) {
                $summary = $statsService->getQuestionRatingSummary($question);
                $lines[] = "   - Всего оценок: {$summary['total']}, Средний балл: {$summary['average']} / 10, Медиана: {$summary['median']}, NPS: {$summary['nps']}";
                $lines[] = "   - Группы: Критики (1–6): {$summary['detractors_pct']}%, Нейтралы (7–8): {$summary['passives_pct']}%, Промоутеры (9–10): {$summary['promoters_pct']}%";
                $distParts = [];
                foreach ($summary['counts'] as $score => $cnt) {
                    $distParts[] = "{$score}: {$cnt}";
                }
                $lines[] = '   - Распределение по баллам (1–10): ' . implode(', ', $distParts);
            } elseif ($question->type === 'file_upload') {
                $count = $question->answers->whereNotNull('value')->count();
                $lines[] = "   - Загружено файлов: {$count} шт.";
            } else {
                $textAnswers = $question->answers->pluck('value')
                    ->map(fn ($v) => trim((string) $v))
                    ->filter()
                    ->values();

                if ($textAnswers->isEmpty()) {
                    $lines[] = '   - Ответы отсутствуют.';
                } else {
                    $lines[] = "   - Текстовые ответы пользователей ({$textAnswers->count()} шт.):";
                    foreach ($textAnswers->take(40) as $ans) {
                        $lines[] = "     • \"{$ans}\"";
                    }
                }
            }
        }

        return implode("\n", $lines);
    }
}
