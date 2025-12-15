<?php

namespace App\Exports;

use App\Models\QuestionAnswer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

// ДОБАВЛЯЕМ эти два интерфейса:
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;

class SurveyRawSheet implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $surveyId;

    public function __construct($surveyId)
    {
        $this->surveyId = $surveyId;
    }

    public function collection()
    {
        // Берем все ответы для конкретного опроса
        return QuestionAnswer::query()
            ->with(['question', 'surveyEntry.user'])
            ->whereHas('question', function ($q) {
                $q->where('survey_id', $this->surveyId);
            })
            ->get();
    }

    public function headings(): array
    {
        return [
            'Дата',
            'Пользователь',
            'Вопрос',
            'Ответ',
        ];
    }


    public function title(): string
    {
        return 'Подробная информация об ответах'; // <-- ПЕРЕВОД
    }
    public function map($answer): array
    {
        $question = $answer->question;
        $answerValue = $answer->value;

        // Если это вопрос с вариантами выбора
        if (in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown'])) {
            // Ищем опцию, ID которой совпадает с value ответа
            $option = $question->options->firstWhere('id', (int) $answerValue);

            // Если опция найдена, используем ее текст
            if ($option) {
                $answerValue = $option->option_text;
            }
        }

        // Если это файл, добавляем предупреждение
        if ($question->type === 'file_upload') {
            $answerValue = 'Файл: ' . $answerValue;
        }

        return [
            $answer->created_at->format('d.m.Y H:i'),
            $answer->surveyEntry->user ? $answer->surveyEntry->user->name : 'Гость',
            $question->title,
            $answerValue, // <-- ИСПОЛЬЗУЕМ ПРЕОБРАЗОВАННОЕ ЗНАЧЕНИЕ
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Применяем жирный шрифт к первой строке (заголовкам)
        $styles = [
            1 => ['font' => ['bold' => true]],
        ];

        // ИСПРАВЛЕНИЕ 1.2: Выравнивание всех столбцов по левому краю (кроме первой строки)
        $sheet->getStyle('A2:D' . $sheet->getHighestRow())
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

        return $styles;
    }
}
