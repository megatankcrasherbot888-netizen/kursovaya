<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Survey;
use App\Models\SurveyEntry;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class SurveyStatsService
{
    public function getUserStats(User $user): array
    {
        return [
            'createdCount' => $user->surveys()->count(),
            'takenCount' => SurveyEntry::where('user_id', $user->id)
                ->distinct('survey_id')
                ->count('survey_id'),
            'receivedCount' => SurveyEntry::whereHas('survey', fn ($q) => $q->where('user_id', $user->id))
                ->count(),
        ];
    }

    public function getTopUsers(int $limit = 5, int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);

        return SurveyEntry::query()
            ->select('user_id', DB::raw('COUNT(DISTINCT survey_id) as total'))
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $since)
            ->whereHas('user')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->with('user')
            ->get()
            ->map(fn (SurveyEntry $entry) => [
                'id' => $entry->user->id,
                'name' => $entry->user->name,
                'count' => (int) $entry->total,
                'is_admin' => $entry->user->is_admin,
                'avatar' => $entry->user->avatar_url,
            ])
            ->values()
            ->all();
    }

    public function buildSurveyAnalytics(Survey $survey): array
    {
        $totalEntries = $survey->entries()->count();
        $totalViews = (int) $survey->views;

        $completionRate = $totalViews > 0
            ? min(100, round(($totalEntries / $totalViews) * 100, 1)) . '%'
            : '0%';

        $rawActivity = $survey->entries()
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $startDate = ($survey->start_date ?? $survey->created_at)->copy()->startOfDay();
        $latestEntryDate = $rawActivity
            ? Carbon::parse((string) array_key_last($rawActivity))->endOfDay()
            : $startDate->copy()->endOfDay();

        $periodEnd = Carbon::now()->endOfDay();
        if ($latestEntryDate->greaterThan($periodEnd)) {
            $periodEnd = $latestEntryDate;
        }
        if ($startDate->greaterThan($periodEnd)) {
            $periodEnd = $startDate->copy()->endOfDay();
        }

        $period = CarbonPeriod::create($startDate, '1 day', $periodEnd);

        $activity = [];
        $peakDates = [];
        $peakCounts = [];

        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            $count = (int) ($rawActivity[$key] ?? 0);

            $activity[] = [
                'date' => $date->format('d.m.Y'),
                'count' => $count,
            ];
            $peakDates[] = $date->format('d.m');
            $peakCounts[] = $count;
        }

        $avgSeconds = $survey->entries()->avg('duration');

        $avgTimeFormatted = '00:00';
        if ($avgSeconds) {
            $avgTimeFormatted = $avgSeconds >= 3600
                ? gmdate('H:i:s', (int) $avgSeconds)
                : gmdate('i:s', (int) $avgSeconds);
        }

        return [
            'total_entries' => $totalEntries,
            'completion_rate' => $completionRate,
            'activity' => $activity,
            'activity_labels' => array_column($activity, 'date'),
            'activity_data' => array_column($activity, 'count'),
            'peak_dates' => $peakDates,
            'peak_counts' => $peakCounts,
            'avg_time' => $avgTimeFormatted,
        ];
    }

    /**
     * Подсчет ответов по вариантам (сохраняет порядок официальных опций + добавляет кастомные).
     *
     * @return array{counts: array<string, int>, total: int}
     */
    public function getQuestionChoiceSummary(Question $question): array
    {
        $optionMap = $question->options->pluck('option_text', 'id')->toArray();
        $processedCounts = [];

        foreach ($question->options as $option) {
            $processedCounts[$option->option_text] = 0;
        }

        $totalAnswers = 0;
        foreach ($question->answers as $answer) {
            $value = $answer->value;
            if ($value === null || $value === '') {
                continue;
            }

            if (isset($optionMap[$value])) {
                $value = $optionMap[$value];
            }

            $totalAnswers++;
            $processedCounts[$value] = ($processedCounts[$value] ?? 0) + 1;
        }

        $otherOptions = [];
        foreach ($processedCounts as $label => $count) {
            if (!in_array($label, $optionMap, true)) {
                $otherOptions[$label] = $count;
            }
        }
        arsort($otherOptions);

        $finalCounts = [];
        foreach ($question->options as $option) {
            $text = $option->option_text;
            $finalCounts[$text] = $processedCounts[$text];
        }

        return [
            'counts' => $finalCounts + $otherOptions,
            'total' => $totalAnswers,
        ];
    }

    public function buildChartsData(Survey $survey): array
    {
        $chartsData = [];

        foreach ($survey->questions as $question) {
            if (!$question->isChoice()) {
                continue;
            }

            $summary = $this->getQuestionChoiceSummary($question);
            $counts = array_values($summary['counts']);
            $total = $summary['total'];

            $chartsData[$question->id] = [
                'labels' => array_keys($summary['counts']),
                'data' => $counts,
                'percent' => $total > 0
                    ? array_map(fn (int $c) => round(($c / $total) * 100, 1), $counts)
                    : array_fill(0, count($counts), 0),
            ];
        }

        return $chartsData;
    }
}
