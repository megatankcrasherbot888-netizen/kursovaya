<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>


    <div class="results-container">

        <div class="stat-card">
            @php
                if (request('from') === 'my') {
                    $backUrl = route('user.profile', $survey->user);
                } elseif (request('my')) {
                    $backUrl = route('surveys.index', ['my' => 1]);
                } else {
                    $backUrl = route('surveys.index');
                }
            @endphp

            <a href="{{ $backUrl }}" class="nav-link2">Назад</a>



            <h2>Результаты опроса</h2>
            <p>{{ $survey->title }}</p>
            <p>
                Создатель опроса:
                <a href="{{ route('user.profile', $survey->user) }}"
                   style="text-decoration: none; font-weight: bold; color: {{ $survey->user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
            <p>
                Дата начала опроса: {{ \Carbon\Carbon::parse($survey->start_date)->format('d.m.Y H:i') }}
            </p>

        </div>

        @if($isCreator || auth()->user()->is_admin)
        <div class="stats-grid">
                <div class="stat-card">
                    <h3>{{ $stats['total_entries'] }}</h3>
                    <p>Участников</p>
                </div>
                <div class="stat-card">
                    <h3>{{ $stats['completion_rate'] }}</h3>
                    <p>Доходимость</p>
                </div>
                <div class="stat-card">
                    <h3>{{ $stats['avg_time'] }}</h3>
                    <p>Среднее время (мин:сек)</p>
                </div>

                <div class="stat-card stat-card-wide">
                    <p>Активность по дням</p>
                    <div>
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>

            </div>
        @else
            <div class="stat-card">
                Вы просматриваете <b>публичные результаты</b>. Полная аналитика доступна только автору.
            </div>
        @endif


        <div class="results-grid">
            @foreach($survey->questions as $question)
                <div class="chart-card">

                    <div class="chart-header">
                        <h4>{{ $loop->iteration }}. {{ $question->title }}</h4>

                        @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                            <select onchange="updateChartType('chart-{{ $question->id }}', this.value, {{ $question->id }})"
                                    class="chart-select">
                                <option value="bar">Гистограмма</option>
                                <option value="pie">Круговая</option>
                                <option value="doughnut">Пончик</option>
                            </select>
                        @else
                            <span class="badge">
                        {{ $question->type == 'text_input' ? 'Текстовые ответы' : 'Загруженные файлы' }}
                    </span>
                        @endif
                    </div>

                    @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                        <div style="position: relative; height: 250px;">
                            <canvas id="chart-{{ $question->id }}"></canvas>
                        </div>

                    @elseif($question->type === 'text_input')
                        <div class="text-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="text-answer-item">
                                    {{ $answer->value }}
                                    <div class="answer-date">{{ $answer->user }}</div>
                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет ответов</p>
                            @endforelse
                        </div>

                    @elseif($question->type === 'file_upload')
                        <div class="file-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="file-answer-item">
                                    <span style="font-size: 1.2rem;"></span>

                                    <a href="{{ route('surveys.download', $answer->id) }}" class="file-link">
                                        Скачать файл
                                    </a>

                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет загруженных файлов</p>
                            @endforelse
                        </div>
                    @endif

                </div>
            @endforeach
        </div>
        @if($isCreator || auth()->user()->is_admin)
            <div class="export-card">
                Экспорт результутов:
                <div>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'xlsx']) }}" class="nav-link1">
                        Excel
                    </a>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'csv']) }}" class="nav-link2">
                        CSV
                    </a>
                    <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'pdf']) }}" class="nav-link1">
                        PDF
                    </a>
                </div>

            </div>
        @endif
    </div>

    <script>
        const chartInstances = {};
        Chart.register(ChartDataLabels);

        const chartsData = @json($chartsData);

        @if($isCreator || auth()->user()->is_admin)
        const ctxPeak = document.getElementById('peakChart');
        if (ctxPeak) {
            new Chart(ctxPeak, {
                type: 'line',
                data: {
                    labels: @json($stats['peak_dates'] ?? []),
                    datasets: [{
                        label: 'Прохождения',
                        data: @json($stats['peak_counts'] ?? []),
                        borderColor: '#966EBD',
                        backgroundColor: 'rgba(150, 110, 189, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                precision: 0
                            }
                        }
                    },
                    plugins: {
                        datalabels: {
                            display: false
                        }
                    }


                }
            });
        }
        @endif

        function createQuestionChart(canvasId, type, qId) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            const data = chartsData[qId];
            if (!data) return;

            if (chartInstances[canvasId]) chartInstances[canvasId].destroy();

            const backgroundColors = [
                '#966EBD', '#FFC26D'
            ];

            const cfg = {
                type: type,
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Ответы',
                        data: data.data,
                        backgroundColor: backgroundColors,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        datalabels: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    let value = context.raw;
                                    let percent = chartsData[qId].percent[context.dataIndex];
                                    return context.label + ": " + value + " (" + percent + "%)";
                                }
                            }
                        }
                    },
                    scales: {},
                }
            };

            if (type === 'bar') {
                cfg.options.indexAxis = 'y';

                cfg.options.scales = {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            callback: function(value) {
                                if (Number.isInteger(value)) return value;
                                return null;
                            }
                        }
                    },
                    y: {
                        grid: { display: false }
                    }
                };

                cfg.options.layout = {
                    padding: {
                        right: 42
                    }
                };

                cfg.options.plugins.datalabels = {
                    anchor: 'end',
                    align: 'right',
                    clamp: true,
                    clip: false,
                    formatter: function(value, ctx) {
                        let percent = chartsData[qId].percent[ctx.dataIndex];
                        return percent + "%";
                    },
                    color: '#404040'
                };
            }

            if (type === 'pie' || type === 'doughnut') {
                cfg.options.scales = {};

                cfg.options.plugins.datalabels = {
                    formatter: (value, ctx) => {
                        let percent = chartsData[qId].percent[ctx.dataIndex];
                        return percent > 5 ? percent + '%' : '';
                    },
                    color: '#fff',
                    textShadowBlur: 2,
                    textShadowColor: 'rgba(0,0,0,0.5)',
                    font: {
                        weight: 'bold'
                    }
                };
            }

            chartInstances[canvasId] = new Chart(ctx, cfg);
        }

        window.updateChartType = function(canvasId, newType, qId) {
            createQuestionChart(canvasId, newType, qId);
        }

        document.addEventListener('DOMContentLoaded', function() {
            for (const [qId, data] of Object.entries(chartsData)) {
                createQuestionChart('chart-' + qId, 'bar', qId);
            }
        });
    </script>
</x-app-layout>
