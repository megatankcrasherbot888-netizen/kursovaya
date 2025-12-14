<?php

namespace App\Exports;

use App\Models\Survey;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveySummarySheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    private $surveyId;
    private $summaryData;

    public function __construct($surveyId)
    {
        $this->surveyId = $surveyId;
        $this->loadSummaryData();
    }

    // --- Основная логика подсчета сводных данных ---
// SurveySummarySheet.php (Метод loadSummaryData)

    private function loadSummaryData()
    {
        $survey = Survey::with('questions.options', 'questions.answers')->findOrFail($this->surveyId);
        $data = collect();

        foreach ($survey->questions as $question) {

            // Если это не вопрос с вариантами, пропускаем его для сводки
            if (!in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
                continue;
            }

            // 1. Инициализация и карта вариантов
            $optionMap = $question->options->pluck('option_text', 'id')->toArray();
            $processedCounts = [];
            $totalQuestionAnswers = 0;

            // [ИСПРАВЛЕНИЕ 2.1]: Инициализируем счетчики для ВСЕХ предопределенных вариантов.
            // Это КРИТИЧНО для корректного отображения вариантов с 0 ответов на графике.
            foreach ($question->options as $option) {
                $processedCounts[$option->option_text] = 0;
            }

            // 2. Обработка ответов
            foreach ($question->answers as $answer) {
                $value = $answer->value;

                // Если ответ - это ID опции, заменяем его на текст
                if (isset($optionMap[$value])) {
                    $value = $optionMap[$value];
                }
                // Если это не ID, то это текстовый ответ ("Другое")

                // Считаем общее количество ответов и количество по варианту
                $totalQuestionAnswers++;
                $processedCounts[$value] = ($processedCounts[$value] ?? 0) + 1;
            }

            // 3. Формирование финальных данных

            // Заголовок вопроса как разделитель
            $data->push([
                'Вопрос' => 'ВОПРОС: ' . $question->title,
                'Вариант' => null,
                'Количество' => null,
                'Процент' => null,
                'Общий_Ответов' => $totalQuestionAnswers
            ]);

            // Разделяем официальные варианты и кастомные/текстовые ("Другое")
            $otherOptions = [];

            foreach ($processedCounts as $key => $count) {
                // Если ключ-текст есть в исходной карте вариантов ($optionMap), это официальный вариант
                if (!in_array($key, $optionMap)) {
                    $otherOptions[$key] = $count; // Это кастомный текст "Другое"
                }
            }

            // Сортируем "Другие" по убыванию количества
            arsort($otherOptions);

            // [ИСПРАВЛЕНИЕ 2.2]: Формируем итоговый массив, сохраняя порядок официальных опций
            // (за счет перебора $question->options) и добавляя отсортированные "Другие" в конец.
            $finalCounts = [];

            // 1. Официальные опции (в порядке, заданном вопросом)
            foreach ($question->options as $option) {
                $text = $option->option_text;
                // Счетчик гарантированно существует благодаря [ИСПРАВЛЕНИЕ 2.1]
                $finalCounts[$text] = $processedCounts[$text];
            }

            // 2. Добавляем "Другие"
            $finalCounts = $finalCounts + $otherOptions;


            // Выводим полный список вариантов
            foreach ($finalCounts as $value => $count) {
                $percent = $totalQuestionAnswers > 0 ? round(($count / $totalQuestionAnswers) * 100, 2) : 0;

                $data->push([
                    'Вопрос' => null,
                    'Вариант' => $value,
                    'Количество' => $count,
                    'Процент' => $percent . '%',
                    'Общий_Ответов' => null
                ]);
            }
        }
        $this->summaryData = $data;
    }
    // --- Конец логики ---

    public function collection()
    {
        return $this->summaryData;
    }

    public function headings(): array
    {
        return [
            'Вопрос',
            'Вариант ответа',
            'Количество ответов',
            'Процент',
            'Общее число ответов на вопрос'
        ];
    }

    public function title(): string
    {
        return 'Сводный отчет по ответам';
    }

    public function styles(Worksheet $sheet)
    {
        // Применяем жирный шрифт к первой строке (заголовкам)
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
