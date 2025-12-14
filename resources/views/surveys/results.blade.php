<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>


    <div style="max-width: 1000px; margin: 40px auto; padding: 20px;">

        <div>
            @php
                if (request('from') === 'my') {
                    // Пришли из профиля
                    $backUrl = route('user.profile', $survey->user);
                } elseif (request('my')) {
                    // Пришли из вкладки "Мои опросы"
                    $backUrl = route('surveys.index', ['my' => 1]);
                } else {
                    // Пришли из "Опросы пользователей"
                    $backUrl = route('surveys.index');
                }
            @endphp

            <a href="{{ $backUrl }}" class="nav-link2">Назад</a>



            <h1 style="font-size: 2rem; margin: 0;">Результаты опроса</h1>
            <p style="color: #666;">{{ $survey->title }}</p>
            <p style="color: #666;">
                Создатель опроса:
                {{-- Ссылка на профиль с фиолетовым именем для админа --}}
                <a href="{{ route('user.profile', $survey->user) }}"
                   style="text-decoration: none; font-weight: bold; color: {{ $survey->user->is_admin ? '#8a2be2' : '#333' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
            <p style="color: #666;">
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

                <div class="stat-card" style="grid-column: span 3;">
                    <p style="margin-bottom: 10px; font-weight: bold;">Активность по дням</p>

                    <div style="position: relative; height: 250px;">
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
            </div>
        @else
            <div style="background: #eef; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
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
                            <span class="badge badge-grey">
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
                                    <span style="font-size: 1.2rem;">📎</span>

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
            <div style="display: flex; gap: 10px;">
                <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'xlsx']) }}" class="btn-export">
                    📊 Excel
                </a>
                <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'csv']) }}" class="btn-export">
                    📄 CSV
                </a>
                <a href="{{ route('surveys.export', ['id' => $survey->id, 'format' => 'pdf']) }}" class="btn-export">
                    📕 PDF
                </a>
            </div>
        @endif
    </div>

    <style>
        .stats-grid {
            /* Было 1fr 1fr 2fr, делаем 3 равные колонки для карточек */
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card[style*="span 3"] { grid-column: span 1 !important; }
        }
        .stat-card {
            background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;
        }
        .stat-card h3 { font-size: 2.5rem; color: #007bff; margin: 0; }
        .stat-card p { color: #666; margin: 5px 0 0 0; }

        .results-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 20px;
        }
        .chart-card {
            background: white; border: 1px solid #ddd; border-radius: 8px; padding: 20px;
        }
        .chart-header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;
        }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card[style*="span 2"] { grid-column: span 1 !important; }
        }
    </style>

    <script>
        // Хранилище созданных экземпляров графиков, чтобы можно было их уничтожать перед сменой типа
        const chartInstances = {};
        Chart.register(ChartDataLabels);

        // Данные из PHP (Laravel передает массив как JSON)
        const chartsData = @json($chartsData);

        // 1. Отрисовка графика "Пик нагрузки" (только для автора)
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
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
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
                            ticks: { stepSize: 1, precision: 0 }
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


        // 2. Функция создания графика вопроса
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
                    // По умолчанию отключаем datalabels, включаем только для bar
                    plugins: {
                        datalabels: {
                            display: false // ИЗМЕНЕНИЕ: Отключаем по умолчанию
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    let value = context.raw;
                                    let percent = chartsData[qId].percent[context.dataIndex];
                                    return context.label + ": " + value + " (" + percent + "%)"; // ИЗМЕНЕНИЕ: улучшенный вывод
                                }
                            }
                        }
                    },
                    scales: {}, // Инициализация
                }
            };

            // ——— НАСТРОЙКИ ДЛЯ ГИСТОГРАММЫ (BAR) ———
            if (type === 'bar') {
                cfg.options.indexAxis = 'y'; // Горизонтальный

                cfg.options.scales = {
                    x: {
                        beginAtZero: true,
                    },
                    y: { // ИЗМЕНЕНИЕ: Убедитесь, что метки оси Y не обрезаются
                        grid: { display: false }
                    }
                };

                cfg.options.layout = {
                    padding: {
                        right: 42
                    }
                };

                // Включаем datalabels и настраиваем их
                cfg.options.plugins.datalabels = {
                    anchor: 'end',
                    align: 'right',
                    clamp: true,
                    clip: false,
                    formatter: function(value, ctx) {
                        let percent = chartsData[qId].percent[ctx.dataIndex];
                        return percent + "%";
                    },
                    color: '#404040' // Цвет текста
                };
            }


            // ——— НАСТРОЙКИ ДЛЯ PIE / DOUGHNUT ———
            if (type === 'pie' || type === 'doughnut') {
                cfg.options.scales = {}; // Удаляем оси

                // Включаем datalabels и настраиваем для круговых графиков (проценты внутри)
                cfg.options.plugins.datalabels = {
                    formatter: (value, ctx) => {
                        let percent = chartsData[qId].percent[ctx.dataIndex];
                        return percent > 5 ? percent + '%' : ''; // Показываем только если процент > 5
                    },
                    color: '#fff', // Белый цвет текста
                    textShadowBlur: 2,
                    textShadowColor: 'rgba(0,0,0,0.5)',
                    font: {
                        weight: 'bold'
                    }
                };
            }

            chartInstances[canvasId] = new Chart(ctx, cfg);
        }


        // 3. Функция переключения типа графика
        window.updateChartType = function(canvasId, newType, qId) {
            createQuestionChart(canvasId, newType, qId);
        }

        // 4. Инициализация всех графиков при загрузке (по умолчанию Bar)
        document.addEventListener('DOMContentLoaded', function() {
            for (const [qId, data] of Object.entries(chartsData)) {
                createQuestionChart('chart-' + qId, 'bar', qId);
            }
        });
    </script>
</x-app-layout>
