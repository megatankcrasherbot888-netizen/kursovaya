<!DOCTYPE html>
<html>
<head>
    <title>Сводный Отчет по Опросу: {{ $survey->title }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        /* DejaVu Sans необходим для правильного отображения кириллицы в PDF */
        @font-face {
            font-family: 'DejaVu Sans';
            src: url('{{ storage_path('fonts/DejaVuSans.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 14px; }
        h1 { text-align: center; color: #000; }
        .question-block { margin-bottom: 25px; padding: 15px; border-radius: 5px; background-color: #ffffff; page-break-inside: avoid; }
        .question-title { font-size: 1.2em; color: #966EBD; margin-bottom: 10px; font-weight: bold}
        .summary-row { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px dotted #ccc; }
        .answer-label { width: 70%; }
        .answer-count { width: 15%; text-align: right; font-weight: bold; color: #000; }
        .answer-percent { width: 15%; text-align: right; font-weight: bold; color: #000; }
    </style>
</head>
<body>
<h1>Сводный Отчет</h1>
<h2>{{ $survey->title }}</h2>
<p>Дата отчета: {{ \Carbon\Carbon::now('Asia/Yekaterinburg')->format('d.m.Y H:i') }}</p>

<hr>

@php
    // SummaryData - это коллекция массивов, сгенерированная SurveySummarySheet
    $currentQuestionTitle = null;
@endphp

@foreach($summaryData as $row)
    @if($row['Вариант'] === null && $row['Вопрос'])
        @if($currentQuestionTitle !== null)
            </div> @endif
<div class="question-block">
    <div class="question-title">
        {{ $row['Вопрос'] }}
        {{-- Вывод общего количества ответов (FIX ПУНКТ 1) --}}
        @php
            $totalAnswers = $row['Общий_Ответов'];
        @endphp
        @if($totalAnswers !== null)
            <span style="font-size: 0.9em; color: #000; font-style: normal; margin-left: 10px;">
                        (Всего голосов: {{ $totalAnswers }})
                     </span>
        @endif
    </div>
    @php
        $currentQuestionTitle = $row['Вопрос'];
        // Мы сохранили $totalAnswers выше и здесь больше не нужно его читать из $row
    @endphp
    @elseif($currentQuestionTitle !== null)
        <div class="summary-row">
            <span class="answer-label">{{ $row['Вариант'] }}</span>
            <span class="answer-count">{{ $row['Количество'] }}</span>
            <span class="answer-percent">{{ $row['Процент'] }}</span>
        </div>
    @endif
    @endforeach


</body>
</html>
