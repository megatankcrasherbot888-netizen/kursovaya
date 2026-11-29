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

    /**
     * Разрешает активные фильтры (сегмент аудитории + кросс-фильтр по ответу на вопрос)
     * в список ID анкет SurveyEntry, или возвращает null если фильтр не задан.
     *
     * @return int[]|null
     */
    public function resolveFilteredEntryIds(
        Survey $survey,
        string $segment = 'all',
        ?int $filterQuestionId = null,
        ?string $filterValue = null
    ): ?array {
        $validSegments = ['all', 'authorized', 'guest', 'verified'];
        if (!in_array($segment, $validSegments, true)) {
            $segment = 'all';
        }

        $filterValStr = $filterValue !== null ? trim($filterValue) : '';
        $hasCrossFilter = $filterQuestionId !== null && $filterQuestionId > 0 && $filterValStr !== '';

        if ($segment === 'all' && !$hasCrossFilter) {
            return null;
        }

        $query = $survey->entries();

        if ($segment === 'authorized') {
            $query->whereNotNull('user_id');
        } elseif ($segment === 'guest') {
            $query->whereNull('user_id');
        } elseif ($segment === 'verified') {
            $query->whereNotNull('user_id')
                ->where('duration', '>=', MonetizationService::MIN_DURATION_SECONDS);
        }

        $entryIds = $query->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (!$hasCrossFilter || empty($entryIds)) {
            return $entryIds;
        }

        $question = $survey->questions()->with('options')->find($filterQuestionId);
        if (!$question) {
            return [];
        }

        $matchValues = [$filterValStr];
        if ($question->isChoice() && ctype_digit($filterValStr)) {
            $opt = $question->options->firstWhere('id', (int) $filterValStr);
            if ($opt && $opt->option_text !== '') {
                $matchValues[] = (string) $opt->option_text;
            }
        }

        $answers = QuestionAnswer::query()
            ->where('question_id', $filterQuestionId)
            ->whereIn('survey_entry_id', $entryIds)
            ->get();

        $matchedIds = [];
        foreach ($answers as $answer) {
            $val = (string) ($answer->value ?? '');
            if (in_array($val, $matchValues, true)) {
                $matchedIds[] = (int) $answer->survey_entry_id;
            }
        }

        return array_values(array_unique($matchedIds));
    }

    public function buildSurveyAnalytics(Survey $survey, ?array $entryIds = null): array
    {
        $unfilteredTotalEntries = $survey->entries()->count();
        $baseQuery = fn () => $survey->entries()
            ->when($entryIds !== null, fn ($q) => $q->whereIn('id', $entryIds));

        $totalEntries = $entryIds === null ? $unfilteredTotalEntries : $baseQuery()->count();
        $totalViews = (int) $survey->views;

        $completionRate = $totalViews > 0
            ? min(100, round(($unfilteredTotalEntries / $totalViews) * 100, 1)) . '%'
            : '0%';

        $rawActivity = $baseQuery()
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
        $authorizedEntries = $baseQuery()->whereNotNull('user_id')->count();
        $guestEntries = max(0, $totalEntries - $authorizedEntries);
        $authorizedPercent = $totalEntries > 0
            ? round(($authorizedEntries / $totalEntries) * 100, 1)
            : 0.0;
        $verifiedEntries = $baseQuery()
            ->whereNotNull('user_id')
            ->where('duration', '>=', MonetizationService::MIN_DURATION_SECONDS)
            ->count();

        // Глубокий анализ времени прохождения
        $durations = $baseQuery()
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
        $b4 = 0; // 181..300
        $b5 = 0; // 301..600
        $b6 = 0; // > 600

        foreach ($durations as $d) {
            if ($d < 30) {
                $b1++;
            } elseif ($d <= 60) {
                $b2++;
            } elseif ($d <= 180) {
                $b3++;
            } elseif ($d <= 300) {
                $b4++;
            } elseif ($d <= 600) {
                $b5++;
            } else {
                $b6++;
            }
        }

        $durationBucketsLabels = ['До 30 сек', '30–60 сек', '1–3 мин', '3–5 мин', '5–10 мин', 'Более 10 мин'];
        $durationBucketsData = [$b1, $b2, $b3, $b4, $b5, $b6];

        // Активность по времени суток
        $tz = config('app.timezone');
        $night = 0;
        $morning = 0;
        $day = 0;
        $evening = 0;

        foreach ($baseQuery()->pluck('created_at') as $dt) {
            if (!$dt) {
                continue;
            }
            $hour = Carbon::parse($dt)->timezone($tz)->hour;
            if ($hour <= 5) {
                $night++;
            } elseif ($hour <= 11) {
                $morning++;
            } elseif ($hour <= 17) {
                $day++;
            } else {
                $evening++;
            }
        }

        $timeOfDayLabels = ['Ночь (00–06)', 'Утро (06–12)', 'День (12–18)', 'Вечер (18–24)'];
        $timeOfDayData = [$night, $morning, $day, $evening];
        $peakTimeOfDay = '—';
        if ($totalEntries > 0) {
            $maxTod = max($timeOfDayData);
            if ($maxTod > 0) {
                $peakIdx = array_search($maxTod, $timeOfDayData, true);
                if ($peakIdx !== false) {
                    $peakTimeOfDay = $timeOfDayLabels[$peakIdx];
                }
            }
        }

        // Воронка прохождения вопросов (для ветвящихся опросов)
        $branchFunnel = [];
        if ($survey->isBranched()) {
            $questions = $survey->questions()->orderBy('order')->get();
            $qIds = $questions->pluck('id')->all();

            $answerCounts = QuestionAnswer::query()
                ->whereIn('question_id', $qIds)
                ->when($entryIds !== null, fn ($q) => $q->whereIn('survey_entry_id', $entryIds))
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
            'unfiltered_total_entries' => $unfilteredTotalEntries,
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
            'time_of_day_labels' => $timeOfDayLabels,
            'time_of_day_data' => $timeOfDayData,
            'peak_time_of_day' => $peakTimeOfDay,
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
    public function getQuestionChoiceSummary(Question $question, ?array $entryIds = null): array
    {
        $entryMap = $entryIds !== null ? array_flip(array_map('intval', $entryIds)) : null;
        $optionMap = $question->options->pluck('option_text', 'id')->toArray();
        $processedCounts = [];

        foreach ($question->options as $option) {
            $processedCounts[$option->option_text] = 0;
        }

        $totalAnswers = 0;
        foreach ($question->answers as $answer) {
            if ($entryMap !== null && !isset($entryMap[(int) $answer->survey_entry_id])) {
                continue;
            }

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

    /**
     * Подсчет оценок по шкале 1–10 (среднее, медиана, NPS и распределение по баллам).
     *
     * @return array{
     *     counts: array<int, int>,
     *     total: int,
     *     average: float,
     *     median: float,
     *     promoters: int,
     *     passives: int,
     *     detractors: int,
     *     nps: int,
     *     promoters_pct: float,
     *     passives_pct: float,
     *     detractors_pct: float
     * }
     */
    public function getQuestionRatingSummary(Question $question, ?array $entryIds = null): array
    {
        $entryMap = $entryIds !== null ? array_flip(array_map('intval', $entryIds)) : null;
        $counts = array_fill(1, 10, 0);
        $values = [];

        foreach ($question->answers as $answer) {
            if ($entryMap !== null && !isset($entryMap[(int) $answer->survey_entry_id])) {
                continue;
            }

            $raw = trim((string) ($answer->value ?? ''));
            if ($raw === '' || !ctype_digit($raw)) {
                continue;
            }

            $score = (int) $raw;
            if ($score < 1 || $score > 10) {
                continue;
            }

            $counts[$score]++;
            $values[] = $score;
        }

        $total = count($values);
        sort($values);

        $average = $total > 0 ? round(array_sum($values) / $total, 1) : 0.0;

        if ($total === 0) {
            $median = 0.0;
        } elseif ($total % 2 === 1) {
            $median = (float) $values[intdiv($total, 2)];
        } else {
            $median = round(($values[$total / 2 - 1] + $values[$total / 2]) / 2, 1);
        }

        $promoters = 0;
        $passives = 0;
        $detractors = 0;

        foreach ($values as $v) {
            if ($v >= 9) {
                $promoters++;
            } elseif ($v >= 7) {
                $passives++;
            } else {
                $detractors++;
            }
        }

        $nps = $total > 0 ? (int) round((($promoters - $detractors) / $total) * 100) : 0;
        $promotersPct = $total > 0 ? round(($promoters / $total) * 100, 1) : 0.0;
        $passivesPct = $total > 0 ? round(($passives / $total) * 100, 1) : 0.0;
        $detractorsPct = $total > 0 ? round(($detractors / $total) * 100, 1) : 0.0;

        return [
            'counts' => $counts,
            'total' => $total,
            'average' => $average,
            'median' => $median,
            'promoters' => $promoters,
            'passives' => $passives,
            'detractors' => $detractors,
            'nps' => $nps,
            'promoters_pct' => $promotersPct,
            'passives_pct' => $passivesPct,
            'detractors_pct' => $detractorsPct,
        ];
    }

    public function buildChartsData(Survey $survey, ?array $entryIds = null): array
    {
        $chartsData = [];

        foreach ($survey->questions as $question) {
            if ($question->isChoice()) {
                $summary = $this->getQuestionChoiceSummary($question, $entryIds);
                $counts = array_values($summary['counts']);
                $total = $summary['total'];

                $chartsData[$question->id] = [
                    'labels' => array_keys($summary['counts']),
                    'data' => $counts,
                    'percent' => $total > 0
                        ? array_map(fn (int $c) => round(($c / $total) * 100, 1), $counts)
                        : array_fill(0, count($counts), 0),
                ];
            } elseif ($question->isRating()) {
                $summary = $this->getQuestionRatingSummary($question, $entryIds);
                $counts = array_values($summary['counts']);
                $total = $summary['total'];

                $chartsData[$question->id] = [
                    'is_rating' => true,
                    'labels' => array_map('strval', array_keys($summary['counts'])),
                    'data' => $counts,
                    'percent' => $total > 0
                        ? array_map(fn (int $c) => round(($c / $total) * 100, 1), $counts)
                        : array_fill(0, count($counts), 0),
                    'rating_summary' => [
                        'average' => $summary['average'],
                        'median' => $summary['median'],
                        'nps' => $summary['nps'],
                        'promoters_pct' => $summary['promoters_pct'],
                        'passives_pct' => $summary['passives_pct'],
                        'detractors_pct' => $summary['detractors_pct'],
                        'total' => $summary['total'],
                    ],
                ];
            }
        }

        return $chartsData;
    }
}
