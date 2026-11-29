<?php

namespace App\Exports;

use App\Models\QuestionAnswer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveyRawSheet implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    public function __construct(protected int $surveyId) {}

    public function collection(): Collection
    {
        return QuestionAnswer::query()
            ->with(['question.options', 'surveyEntry.user'])
            ->whereHas('question', fn ($q) => $q->where('survey_id', $this->surveyId))
            ->orderBy('survey_entry_id')
            ->orderBy('id')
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
        return 'Подробная информация об ответах';
    }

    public function map($answer): array
    {
        $question = $answer->question;
        $answerValue = $answer->value;

        if ($question->isChoice()) {
            if (ctype_digit((string) $answerValue)) {
                $option = $question->options->firstWhere('id', (int) $answerValue);
                if ($option) {
                    $answerValue = $option->option_text;
                }
            }
        } elseif ($question->type === 'file_upload') {
            $answerValue = 'Файл: ' . $answerValue;
        }

        return [
            $answer->created_at->format('d.m.Y H:i'),
            $answer->surveyEntry?->user?->name ?? 'Гость',
            $question->title,
            $answerValue,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestRow();
        if ($highestRow >= 2) {
            $sheet->getStyle('A2:D' . $highestRow)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
