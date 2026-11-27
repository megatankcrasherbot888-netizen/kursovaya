<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Models\Survey;
use App\Models\SurveyEntry;
use App\Models\User;
use App\Services\MonetizationService;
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
                'is_pro' => !$entry->user->is_admin && $entry->user->hasPro(),
                'avatar' => $entry->user->avatar_url,
            ])
            ->values()
            ->all();
    }

    private function formatDuration(int $seconds): string
    {
        return $seconds >= 3600
            ? gmdate('H:i:s', $seconds)
            : gmdate('i:s', $seconds);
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

        // Аудитория и качество трафика
        $authorizedEntries = $survey->entries()->whereNotNull('user_id')->count();
        $guestEntries = max(0, $totalEntries - $authorizedEntries);
        $authorizedPercent = $totalEntries > 0
            ? round(($authorizedEntries / $totalEntries) * 100, 1)
            : 0.0;
        $verifiedEntries = $survey->entries()
            ->whereNotNull('user_id')
            ->where('duration', '>=', MonetizationService::MIN_DURATION_SECONDS)
            ->count();

        // Глубокий анализ времени прохождения
        $durations = $survey->entries()
            ->whereNotNull('duration')
            ->where('duration', '>=', 0)
            ->pluck('duration')
            ->map(fn ($d) => (int) $d)
            ->sort()
            ->values()
            ->all();

        $durationCount = count($durations);
        $avgTimeFormatted = $durationCount > 0
            ? $this->formatDuration((int) round(array_sum($durations) / $durationCount))
            : '00:00';

        if ($durationCount > 0) {
            $minSeconds = $durations[0];
            $maxSeconds = $durations[$durationCount - 1];
            if ($durationCount % 2 === 1) {
                $medianSeconds = $durations[intdiv($durationCount, 2)];
            } else {
                $medianSeconds = (int) round(($durations[$durationCount / 2 - 1] + $durations[$durationCount / 2]) / 2);
            }

            $minTime = $this->formatDuration($minSeconds);
            $medianTime = $this->formatDuration($medianSeconds);
            $maxTime = $this->formatDuration($maxSeconds);
        } else {
            $minTime = '00:00';
            $medianTime = '00:00';
            $maxTime = '00:00';
        }

        $b1 = 0; // < 30
        $b2 = 0; // 30..60
        $b3 = 0; // 61..180
        $b4 = 0; // > 180

        foreach ($durations as $d) {
            if ($d < 30) {
                $b1++;
            } elseif ($d <= 60) {
                $b2++;
            } elseif ($d <= 180) {
                $b3++;
            } else {
                $b4++;
            }
        }

        $durationBucketsLabels = ['До 30 сек', '30–60 сек', '1–3 мин', 'Более 3 мин'];
        $durationBucketsData = [$b1, $b2, $b3, $b4];

        // Воронка прохождения вопросов (для ветвящихся опросов)
        $branchFunnel = [];
        if ($survey->isBranched()) {
            $questions = $survey->questions()->orderBy('order')->get();
            $qIds = $questions->pluck('id')->all();

            $answerCounts = QuestionAnswer::query()
                ->whereIn('question_id', $qIds)
                ->select('question_id', DB::raw('COUNT(DISTINCT survey_entry_id) as cnt'))
                ->groupBy('question_id')
                ->pluck('cnt', 'question_id')
                ->toArray();

            foreach ($questions as $i => $q) {
                $cnt = (int) ($answerCounts[$q->id] ?? 0);
                $pct = $totalEntries > 0
                    ? min(100.0, round(($cnt / $totalEntries) * 100, 1))
                    : 0.0;

                $branchFunnel[] = [
                    'number' => $i + 1,
                    'title' => $q->title,
                    'reached_count' => $cnt,
                    'reached_percent' => $pct,
                ];
            }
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
            'min_time' => $minTime,
            'median_time' => $medianTime,
            'max_time' => $maxTime,
            'duration_buckets_labels' => $durationBucketsLabels,
            'duration_buckets_data' => $durationBucketsData,
            'authorized_entries' => $authorizedEntries,
            'guest_entries' => $guestEntries,
            'authorized_percent' => $authorizedPercent,
            'verified_entries' => $verifiedEntries,
            'branch_funnel' => $branchFunnel,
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
