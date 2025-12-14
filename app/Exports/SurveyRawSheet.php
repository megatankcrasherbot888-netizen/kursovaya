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

    public function map($answer): array
    {
        return [
            $answer->created_at->format('d.m.Y H:i'),
            $answer->surveyEntry->user ? $answer->surveyEntry->user->name : 'Гость',
            $answer->question->title,
            $answer->value,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Применяем жирный шрифт к первой строке (заголовкам)
            1 => ['font' => ['bold' => true]],
        ];
    }
}
