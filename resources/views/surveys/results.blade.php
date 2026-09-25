<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>

    <div class="results-container">

        <div class="stat-card" data-aos="zoom-in">
            @php
                if (request('from') === 'my') {
                    $backUrl = route('user.profile',$survey->user);
                } elseif (request('my')) {
                    $backUrl = route('surveys.index', ['my' => 1]);                 } else {$backUrl = route('surveys.index');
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
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['total_entries'] }}</h3>
                    <p>Участников</p>
                </div>
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['completion_rate'] }}</h3>
                    <p>Доходимость</p>
                </div>
                <div class="stat-card" data-aos="zoom-in">
                    <h3>{{ $stats['avg_time'] }}</h3>
                    <p>Среднее время (мин:сек)</p>
                </div>

                <div class="stat-card stat-card-wide" data-aos="zoom-in">
                    <p>Активность по дням</p>
                    <div>
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- БЛОК ИИ-АНАЛИТИКИ -->
            <div class="ai-report-card stat-card"
                 data-aos="zoom-in"
                 x-data="aiReportManager({{ $survey->id }}, '{{$survey->ai_report_status ?? 'idle' }}')"
                 x-init="init()">

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <h3 style="margin: 0;">ИИ-Аналитика и Отчет</h3>

                    <button type="button"
                            class="nav-link1"
                            @click="startGeneration()"
                            :disabled="status === 'pending'">
                        <template x-if="status === 'pending'">
                            <span><span class="ai-spinner"></span>Генерируется...</span>
                        </template>
                        <template x-if="status !== 'pending'">
                            <span x-text="status === 'completed' ? 'Перегенерировать отчет' : 'Сгенерировать ИИ-отчет'"></span>
                        </template>
                    </button>
                </div>

                <!-- Состояние: В процессе генерации -->
                <div x-show="status === 'pending'" style="margin-top: 1rem;" class="status-message">
                    <span class="ai-spinner"></span> Идет анализ данных и формирование отчета с помощью ИИ. Это может занять до 1-2 минут...
                </div>

                <!-- Состояние: Ошибка -->
                <div x-show="status === 'failed'" style="margin-top: 1rem; color: var(--color-danger, #e3342f);" class="error-message">
                    <strong>Произошла ошибка:</strong>
                    <p x-text="errorMessage" style="margin-top: 0.5rem;"></p>
                </div>

                <!-- Состояние: Готово -->
                <div x-show="status === 'completed' && reportText" style="margin-top: 1rem;">
                    <hr style="margin-bottom: 1rem; border: 0; border-top: 1px solid #e2e8f0;">
                    <div class="report-content" x-html="reportText"></div>
                </div>
            </div>
        @else
            <div class="stat-card-pub" data-aos="zoom-in">
                Вы просматриваете <b>публичные результаты</b>. Полная аналитика доступна только автору.
            </div>
        @endif

        <div class="results-grid">
            @foreach($survey->questions as $question)
                <div class="chart-card" data-aos="zoom-in">

                    <div class="chart-header">
                        <h4>{{ $loop->iteration }}. {{$question->title }}</h4>

                        @if(in_array($question->type, ['single_choice', 'multiple_choice', 'dropdown']))
                            <select onchange="updateChartType('chart-{{ $question->id }}', this.value, {{$question->id }})"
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
            <div class="export-card" data-aos="zoom-in">
                Экспорт результатов:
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
        window.resultsConfig = {
            chartsData: @json($chartsData),
            stats: {
                peak_dates: @json($stats['peak_dates'] ?? []),
                peak_counts: @json($stats['peak_counts'] ?? [])
            }
        };

        function aiReportManager(surveyId, initialStatus) {
            return {
                surveyId: surveyId,
                status: initialStatus || 'idle',
                reportText: @json($survey->ai_report ?? ''),
                errorMessage: @json($survey->ai_report_error ?? ''),
                pollInterval: null,

                init() {
                    if (this.status === 'pending') {
                        this.startPolling();
                    }
                },

                async startGeneration() {
                    this.status = 'pending';
                    this.errorMessage = '';

                    try {
                        const res = await fetch(`/surveys/${this.surveyId}/generate-ai-report`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });

                        if (!res.ok) {
                            const errData = await res.json();
                            throw new Error(errData.message || 'Ошибка запуска генерации');
                        }

                        this.startPolling();
                    } catch (err) {
                        this.status = 'failed';
                        this.errorMessage = err.message || 'Не удалось отправить запрос.';
                    }
                },

                startPolling() {
                    if (this.pollInterval) clearInterval(this.pollInterval);

                    this.pollInterval = setInterval(async () => {
                        try {
                            const res = await fetch(`/surveys/${this.surveyId}/ai-report-status`);
                            const data = await res.json();

                            this.status = data.status;

                            if (data.status === 'completed') {
                                this.reportText = data.report;
                                clearInterval(this.pollInterval);
                            } else if (data.status === 'failed') {
                                this.errorMessage = data.error || 'Ошибка при формировании отчета.';
                                clearInterval(this.pollInterval);
                            }
                        } catch (e) {
                            console.error('Polling error:', e);
                        }
                    }, 3000);
                }
            }
        }
    </script>
</x-app-layout>
