<!DOCTYPE html>
<html>
<head>
    <title>Сводный Отчет по Опросу: {{ $survey->title }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 14px; }
        h1 { text-align: center; color: #000; }
        .question-block { margin-bottom: 25px; padding: 15px; border-radius: 5px; background-color: #ffffff; page-break-inside: avoid; }
        .question-title { font-size: 1.2em; color: #966EBD; margin-bottom: 10px; font-weight: bold; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table td { padding: 5px 0; border-bottom: 1px dotted #ccc; }
        .answer-label { width: 70%; }
        .answer-count { width: 15%; text-align: right; font-weight: bold; color: #000; }
        .answer-percent { width: 15%; text-align: right; font-weight: bold; color: #000; }
        .empty-msg { text-align: center; margin-top: 30px; font-style: italic; color: #555; }
    </style>
</head>
<body>
<h1>Сводный Отчет</h1>
<h2>{{ $survey->title }}</h2>
<p>Дата отчета: {{ \Carbon\Carbon::now(config('app.timezone'))->format('d.m.Y H:i') }}</p>

<hr>

@if($summaryData->isEmpty())
    <p class="empty-msg">В этом опросе нет вопросов с выбором вариантов ответа.</p>
@else
    @php $currentQuestionTitle = null; @endphp

    @foreach($summaryData as $row)
        @if($row['Вариант'] === null && $row['Вопрос'])
            @if($currentQuestionTitle !== null)
                    </table>
                </div>
            @endif
            <div class="question-block">
                <div class="question-title">
                    {{ $row['Вопрос'] }}
                    @if($row['Общий_Ответов'] !== null)
                        <span style="font-size: 0.9em; color: #000; font-style: normal; margin-left: 10px;">
                            (Всего голосов: {{ $row['Общий_Ответов'] }})
                        </span>
                    @endif
                </div>
                <table class="summary-table">
            @php $currentQuestionTitle = $row['Вопрос']; @endphp
        @elseif($currentQuestionTitle !== null)
            <tr>
                <td class="answer-label">{{ $row['Вариант'] }}</td>
                <td class="answer-count">{{ $row['Количество'] }}</td>
                <td class="answer-percent">{{ $row['Процент'] }}</td>
            </tr>
        @endif
    @endforeach

    @if($currentQuestionTitle !== null)
            </table>
        </div>
    @endif
@endif

</body>
</html>
