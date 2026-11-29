<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Аналитический отчёт: {{ $survey->title }}</title>
    <style>
        @page {
            margin: 22px 24px 38px 24px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            line-height: 1.45;
            color: #111116;
            margin: 0;
            padding: 0;
        }
        .pdf-footer {
            position: fixed;
            bottom: -24px;
            left: 0;
            right: 0;
            height: 20px;
            font-size: 8.5px;
            color: #848494;
            border-top: 1px solid #E6E6EE;
            padding-top: 4px;
        }
        .pdf-footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-header {
            background-color: #F8F8FA;
            border: 1px solid #E2E2EC;
            border-top: 3px solid #966EBD;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 14px;
        }
        .brand-row {
            font-size: 11px;
            font-weight: bold;
            color: #966EBD;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .report-title {
            font-size: 16px;
            font-weight: bold;
            color: #111116;
            margin: 0 0 6px 0;
        }
        .meta-line {
            font-size: 9.5px;
            color: #52525E;
        }
        .badge-inline {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            background-color: #EFE8F7;
            color: #6E4499;
            border: 1px solid #D9C8EC;
        }
        .section-heading {
            font-size: 12.5px;
            font-weight: bold;
            color: #111116;
            margin: 16px 0 8px 0;
            padding-bottom: 4px;
            border-bottom: 1.5px solid #E6E6EE;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 10px -8px;
        }
        .kpi-cell {
            width: 25%;
            vertical-align: top;
            background-color: #F8F8FA;
            border: 1px solid #E4E4EE;
            border-radius: 6px;
            padding: 10px 11px;
        }
        .kpi-label {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #848494;
            margin-bottom: 4px;
        }
        .kpi-val {
            font-size: 16px;
            font-weight: bold;
            color: #111116;
            margin-bottom: 4px;
        }
        .kpi-sub {
            font-size: 8.2px;
            color: #52525E;
        }
        .two-col-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin: 0 -10px 10px -10px;
        }
        .two-col-cell {
            width: 50%;
            vertical-align: top;
            background-color: #FFFFFF;
            border: 1px solid #E4E4EE;
            border-radius: 6px;
            padding: 10px 12px;
        }
        .card-box {
            background-color: #FFFFFF;
            border: 1px solid #E4E4EE;
            border-radius: 6px;
            padding: 11px 13px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .card-subtitle {
            font-size: 11px;
            font-weight: bold;
            color: #111116;
            margin: 0 0 8px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table td, .data-table th {
            padding: 4px 4px;
            border-bottom: 1px solid #EFEFF5;
            font-size: 9.2px;
            vertical-align: middle;
        }
        .data-table th {
            text-align: left;
            color: #848494;
            font-size: 8.2px;
            text-transform: uppercase;
            border-bottom: 1px solid #E2E2EC;
        }
        .bar-track {
            width: 100%;
            height: 7px;
            background-color: #EFEFF5;
            border-radius: 4px;
            overflow: hidden;
        }
        .bar-fill-purple {
            height: 7px;
            background-color: #966EBD;
            border-radius: 4px;
        }
        .bar-fill-yellow {
            height: 7px;
            background-color: #FFC26D;
            border-radius: 4px;
        }
        .bar-fill-coral {
            height: 7px;
            background-color: #D96B78;
            border-radius: 4px;
        }
        .question-title {
            font-size: 11px;
            font-weight: bold;
            color: #111116;
            margin: 0 0 6px 0;
        }
        .question-meta {
            font-size: 8.5px;
            color: #848494;
            font-weight: normal;
            margin-left: 6px;
        }
        .rating-kpi-strip {
            width: 100%;
            border-collapse: collapse;
            background-color: #F8F8FA;
            border: 1px solid #E4E4EE;
            border-radius: 4px;
            margin-bottom: 8px;
        }
        .rating-kpi-strip td {
            padding: 6px 8px;
            font-size: 9.5px;
            border-right: 1px solid #E4E4EE;
        }
        .rating-kpi-strip td:last-child {
            border-right: none;
        }
        .nps-seg-table {
            width: 100%;
            border-collapse: collapse;
            height: 8px;
            margin-bottom: 6px;
        }
        .nps-seg-table td {
            padding: 0;
            height: 8px;
        }
        .text-answer-row {
            padding: 5px 7px;
            background-color: #F8F8FA;
            border: 1px solid #EFEFF5;
            border-radius: 4px;
            margin-bottom: 4px;
            font-size: 9.2px;
        }
        .text-answer-date {
            font-size: 8px;
            color: #848494;
            margin-top: 2px;
        }
        .ai-section {
            background-color: #F8F8FA;
            border: 1px solid #D9C8EC;
            border-left: 3px solid #966EBD;
            border-radius: 6px;
            padding: 12px 15px;
            margin-top: 10px;
        }
        .ai-section h1, .ai-section h2, .ai-section h3, .ai-section h4 {
            color: #6E4499;
            margin: 10px 0 4px 0;
            font-size: 11px;
        }
        .ai-section h1 {
            font-size: 12.5px;
        }
        .ai-section p {
            margin: 0 0 6px 0;
            font-size: 9.6px;
        }
        .ai-section ul, .ai-section ol {
            margin: 4px 0 8px 16px;
            padding: 0;
        }
        .ai-section li {
            margin-bottom: 3px;
            font-size: 9.5px;
        }
        .text-right {
            text-align: right;
        }
        .muted {
            color: #848494;
        }
    </style>
</head>
<body>
<div class="pdf-footer">
    <table class="pdf-footer-table">
        <tr>
            <td>SurveyHub · Аналитический отчёт</td>
            <td class="text-right">Сформирован: {{ $generatedAt }}</td>
        </tr>
    </table>
</div>

@php
    $totalEntries = (int) ($stats['total_entries'] ?? 0);
    $surveyTypeLabel = $survey->isBranched() ? 'С ветвлением' : 'Обычный';
@endphp

<div class="pdf-header">
    <div class="brand-row">SurveyHub · Аналитический отчёт</div>
    <h1 class="report-title">{{ $survey->title }}</h1>
    <div class="meta-line">
        Автор: <strong>{{ $survey->user?->name ?? 'Неизвестно' }}</strong>
        &nbsp;·&nbsp;
        Тип: <span class="badge-inline">{{ $surveyTypeLabel }}</span>
        &nbsp;·&nbsp;
        Дата формирования: {{ $generatedAt }}
    </div>
</div>

<div class="section-heading">1. Сводные показатели (KPI)</div>
<table class="kpi-table">
    <tr>
        <td class="kpi-cell">
            <div class="kpi-label">Участников</div>
            <div class="kpi-val">{{ $totalEntries }}</div>
            <div class="kpi-sub">Заполненных анкет</div>
        </td>
        <td class="kpi-cell">
            <div class="kpi-label">Доходимость</div>
            <div class="kpi-val">{{ $stats['completion_rate'] ?? '0%' }}</div>
            <div class="kpi-sub">Просмотров: {{ (int) $survey->views }}</div>
        </td>
        <td class="kpi-cell">
            <div class="kpi-label">Среднее время</div>
            <div class="kpi-val">{{ $stats['avg_time'] ?? '00:00' }}</div>
            <div class="kpi-sub">Мед: {{ $stats['median_time'] ?? '00:00' }} · Мин: {{ $stats['min_time'] ?? '00:00' }} · Макс: {{ $stats['max_time'] ?? '00:00' }}</div>
        </td>
        <td class="kpi-cell">
            <div class="kpi-label">Аудитория</div>
            <div class="kpi-val">{{ $stats['authorized_percent'] ?? 0 }}%</div>
            <div class="kpi-sub">Авт: {{ $stats['authorized_entries'] ?? 0 }} · Гости: {{ $stats['guest_entries'] ?? 0 }} · Вериф: {{ $stats['verified_entries'] ?? 0 }}</div>
        </td>
    </tr>
</table>

<div class="section-heading">2. Поведение и активность аудитории</div>
<table class="two-col-table">
    <tr>
        <td class="two-col-cell">
            <div class="card-subtitle">Время прохождения (6 корзин)</div>
            <table class="data-table">
                @foreach($stats['duration_buckets_labels'] ?? [] as $idx => $label)
                    @php
                        $cnt = (int) (($stats['duration_buckets_data'][$idx]) ?? 0);
                        $pct = $totalEntries > 0 ? round(($cnt / $totalEntries) * 100, 1) : 0;
                    @endphp
                    <tr>
                        <td style="width: 34%;">{{ $label }}</td>
                        <td style="width: 38%;">
                            <div class="bar-track">
                                <div class="bar-fill-purple" style="width: {{ min(100, $pct) }}%;"></div>
                            </div>
                        </td>
                        <td style="width: 28%;" class="text-right"><strong>{{ $cnt }}</strong> ({{ $pct }}%)</td>
                    </tr>
                @endforeach
            </table>
        </td>
        <td class="two-col-cell">
            <div class="card-subtitle">
                Активность по времени суток
                <span class="question-meta">Пик: {{ $stats['peak_time_of_day'] ?? '—' }}</span>
            </div>
            <table class="data-table">
                @foreach($stats['time_of_day_labels'] ?? [] as $idx => $label)
                    @php
                        $cnt = (int) (($stats['time_of_day_data'][$idx]) ?? 0);
                        $pct = $totalEntries > 0 ? round(($cnt / $totalEntries) * 100, 1) : 0;
                    @endphp
                    <tr>
                        <td style="width: 38%;">{{ $label }}</td>
                        <td style="width: 34%;">
                            <div class="bar-track">
                                <div class="bar-fill-yellow" style="width: {{ min(100, $pct) }}%;"></div>
                            </div>
                        </td>
                        <td style="width: 28%;" class="text-right"><strong>{{ $cnt }}</strong> ({{ $pct }}%)</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

@if($survey->isBranched() && !empty($stats['branch_funnel']))
    <div class="card-box">
        <div class="card-subtitle">Воронка прохождения веток</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 14%;">Шаг</th>
                    <th style="width: 44%;">Вопрос</th>
                    <th style="width: 24%;">Прогресс</th>
                    <th style="width: 18%;" class="text-right">Дошли</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stats['branch_funnel'] as $step)
                    <tr>
                        <td>Вопрос {{ $step['number'] }}</td>
                        <td>{{ $step['title'] }}</td>
                        <td>
                            <div class="bar-track">
                                <div class="bar-fill-purple" style="width: {{ min(100, $step['reached_percent']) }}%;"></div>
                            </div>
                        </td>
                        <td class="text-right"><strong>{{ $step['reached_count'] }}</strong> ({{ $step['reached_percent'] }}%)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="section-heading">3. Результаты по вопросам</div>

@foreach($survey->questions as $question)
    <div class="card-box">
        <div class="question-title">
            {{ $loop->iteration }}. {{ $question->title }}
            <span class="question-meta">
                @if($question->isChoice()) Выбор варианта
                @elseif($question->isRating()) Шкала 1–10
                @elseif($question->type === 'text_input') Текстовый ответ
                @elseif($question->type === 'file_upload') Загрузка файла
                @endif
            </span>
        </div>

        @if($question->isChoice())
            @php
                $qData = $chartsData[$question->id] ?? ['labels' => [], 'data' => [], 'percent' => []];
            @endphp
            <table class="data-table">
                @forelse($qData['labels'] as $idx => $optLabel)
                    @php
                        $cnt = (int) ($qData['data'][$idx] ?? 0);
                        $pct = (float) ($qData['percent'][$idx] ?? 0);
                    @endphp
                    <tr>
                        <td style="width: 42%;">{{ $optLabel }}</td>
                        <td style="width: 36%;">
                            <div class="bar-track">
                                <div class="bar-fill-purple" style="width: {{ min(100, $pct) }}%;"></div>
                            </div>
                        </td>
                        <td style="width: 22%;" class="text-right"><strong>{{ $cnt }}</strong> ({{ $pct }}%)</td>
                    </tr>
                @empty
                    <tr><td class="muted">Варианты ответов отсутствуют.</td></tr>
                @endforelse
            </table>

        @elseif($question->isRating())
            @php
                $qData = $chartsData[$question->id] ?? ['labels' => [], 'data' => [], 'percent' => [], 'rating_summary' => []];
                $rs = $qData['rating_summary'] ?? ['average' => 0, 'median' => 0, 'nps' => 0, 'detractors_pct' => 0, 'passives_pct' => 0, 'promoters_pct' => 0, 'total' => 0];
                $detW = (float) ($rs['detractors_pct'] ?? 0);
                $pasW = (float) ($rs['passives_pct'] ?? 0);
                $proW = (float) ($rs['promoters_pct'] ?? 0);
            @endphp
            <table class="rating-kpi-strip">
                <tr>
                    <td>Средний балл: <strong>{{ number_format((float) ($rs['average'] ?? 0), 1, '.', '') }} / 10</strong></td>
                    <td>Медиана: <strong>{{ $rs['median'] ?? 0 }}</strong></td>
                    <td>NPS: <strong>{{ ((int) ($rs['nps'] ?? 0)) > 0 ? '+' . $rs['nps'] : ($rs['nps'] ?? 0) }}</strong></td>
                    <td>Оценок: <strong>{{ $rs['total'] ?? 0 }}</strong></td>
                </tr>
            </table>

            @if(($detW + $pasW + $proW) > 0)
                <table class="nps-seg-table">
                    <tr>
                        @if($detW > 0)<td style="width: {{ $detW }}%; background-color: #D96B78;"></td>@endif
                        @if($pasW > 0)<td style="width: {{ $pasW }}%; background-color: #FFC26D;"></td>@endif
                        @if($proW > 0)<td style="width: {{ $proW }}%; background-color: #966EBD;"></td>@endif
                    </tr>
                </table>
                <div class="meta-line" style="margin-bottom: 8px;">
                    Критики (1–6): <strong>{{ $detW }}%</strong> &nbsp;·&nbsp;
                    Нейтралы (7–8): <strong>{{ $pasW }}%</strong> &nbsp;·&nbsp;
                    Промоутеры (9–10): <strong>{{ $proW }}%</strong>
                </div>
            @endif

            <table class="data-table">
                @foreach($qData['labels'] as $idx => $scoreLabel)
                    @php
                        $scoreInt = (int) $scoreLabel;
                        $cnt = (int) ($qData['data'][$idx] ?? 0);
                        $pct = (float) ($qData['percent'][$idx] ?? 0);
                        $barClass = $scoreInt >= 9 ? 'bar-fill-purple' : ($scoreInt >= 7 ? 'bar-fill-yellow' : 'bar-fill-coral');
                    @endphp
                    <tr>
                        <td style="width: 18%;">Оценка {{ $scoreLabel }}</td>
                        <td style="width: 58%;">
                            <div class="bar-track">
                                <div class="{{ $barClass }}" style="width: {{ min(100, $pct) }}%;"></div>
                            </div>
                        </td>
                        <td style="width: 24%;" class="text-right"><strong>{{ $cnt }}</strong> ({{ $pct }}%)</td>
                    </tr>
                @endforeach
            </table>

        @elseif($question->type === 'text_input')
            @php
                $textAnswers = $question->answers
                    ->filter(fn ($a) => trim((string) $a->value) !== '')
                    ->sortByDesc('created_at')
                    ->values();
            @endphp
            <div class="meta-line" style="margin-bottom: 6px;">
                Всего текстовых ответов: <strong>{{ $textAnswers->count() }}</strong>
                @if($textAnswers->count() > 25)
                    (показаны 25 последних)
                @endif
            </div>
            @forelse($textAnswers->take(25) as $ans)
                <div class="text-answer-row">
                    <div>{{ $ans->value }}</div>
                    <div class="text-answer-date">{{ $ans->created_at?->format('d.m.Y H:i') }}</div>
                </div>
            @empty
                <div class="muted">Ответы отсутствуют.</div>
            @endforelse

        @elseif($question->type === 'file_upload')
            @php
                $filesCount = $question->answers->whereNotNull('value')->count();
            @endphp
            <div class="meta-line">Загружено файлов: <strong>{{ $filesCount }}</strong></div>
        @endif
    </div>
@endforeach

@if($survey->isReportCompleted() && !empty($survey->ai_report))
    <div class="section-heading">4. ИИ-аналитика GigaChat</div>
    <div class="ai-section">
        {!! $survey->ai_report !!}
    </div>
@endif

</body>
</html>
