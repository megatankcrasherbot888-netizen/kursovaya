<?php

namespace App\Exports;

use App\Models\Survey;
use App\Services\SurveyStatsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveySummarySheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    private Collection $summaryData;

    public function __construct(private int $surveyId)
    {
        $this->summaryData = $this->loadSummaryData();
    }

    private function loadSummaryData(): Collection
    {
        $survey = Survey::with(['questions.options', 'questions.answers'])->findOrFail($this->surveyId);
        $statsService = app(SurveyStatsService::class);
        $data = collect();

        foreach ($survey->questions as $question) {
            if ($question->isChoice()) {
                $summary = $statsService->getQuestionChoiceSummary($question);
                $totalAnswers = $summary['total'];

                $data->push([
                    'Вопрос' => 'ВОПРОС: ' . $question->title,
                    'Вариант' => null,
                    'Количество' => null,
                    'Процент' => null,
                    'Общий_Ответов' => $totalAnswers,
                ]);

                foreach ($summary['counts'] as $optionText => $count) {
                    $percent = $totalAnswers > 0 ? round(($count / $totalAnswers) * 100, 2) : 0;

                    $data->push([
                        'Вопрос' => null,
                        'Вариант' => $optionText,
                        'Количество' => $count,
                        'Процент' => $percent . '%',
                        'Общий_Ответов' => null,
                    ]);
                }
            } elseif ($question->isRating()) {
                $summary = $statsService->getQuestionRatingSummary($question);
                $totalAnswers = $summary['total'];

                $data->push([
                    'Вопрос' => 'ВОПРОС: ' . $question->title,
                    'Вариант' => "Среднее: {$summary['average']} / 10 | Медиана: {$summary['median']} | NPS: {$summary['nps']}",
                    'Количество' => null,
                    'Процент' => null,
                    'Общий_Ответов' => $totalAnswers,
                ]);

                foreach ($summary['counts'] as $score => $count) {
                    $percent = $totalAnswers > 0 ? round(($count / $totalAnswers) * 100, 2) : 0;

                    $data->push([
                        'Вопрос' => null,
                        'Вариант' => 'Оценка ' . $score,
                        'Количество' => $count,
                        'Процент' => $percent . '%',
                        'Общий_Ответов' => null,
                    ]);
                }
            }
        }

        return $data;
    }

    public function collection(): Collection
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
            'Общее число ответов на вопрос',
        ];
    }

    public function title(): string
    {
        return 'Сводный отчет по ответам';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
