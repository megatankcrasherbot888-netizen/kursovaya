<x-app-layout>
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
                   style="font-weight: bold; color: {{ $survey->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
            <p>
                Дата начала опроса: {{ $survey->start_date ? $survey->start_date->format('d.m.Y H:i') : '—' }}
            </p>
        </div>

        @if($hasProAccess)
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>{{ $stats['total_entries'] ?? 0 }}</h3>
                    <p>Участников</p>
                </div>
                <div class="stat-card">
                    <h3>{{ $stats['completion_rate'] ?? '0%' }}</h3>
                    <p>Доходимость</p>
                </div>
                <div class="stat-card">
                    <h3>{{ $stats['avg_time'] ?? '00:00' }}</h3>
                    <p>Среднее время</p>
                </div>

                <div class="stat-card stat-card-wide">
                    <p>Активность по дням</p>
                    <div style="position: relative; height: 260px;">
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="ai-report-card stat-card"
                 x-data="aiReportManager({{ $survey->id }}, '{{ $survey->ai_report_status ?? 'idle' }}')"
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

                <div x-show="status === 'pending'" style="margin-top: 1rem;" class="status-message">
                    <span class="ai-spinner"></span> Идет анализ данных и формирование отчета с помощью ИИ. Это может занять до 1–2 минут...
                </div>

                <div x-show="status === 'failed'" style="margin-top: 1rem; color: var(--color-danger, #e3342f);" class="error-message">
                    <strong>Произошла ошибка:</strong>
                    <p x-text="errorMessage" style="margin-top: 0.5rem;"></p>
                </div>

                <div x-show="status === 'completed' && reportText" style="margin-top: 1rem;">
                    <hr style="margin-bottom: 1rem; border: 0; border-top: 1px solid var(--brand-purple-border);">
                    <div class="report-content" x-html="reportText"></div>
                </div>
            </div>
        @elseif($isCreator || auth()->user()?->is_admin)
            <div class="stats-grid" style="grid-template-columns: 1fr; margin-bottom: 20px;">
                <div class="stat-card" style="display: flex; align-items: center; justify-content: space-between; padding: 20px 24px;">
                    <div>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">Всего участников опроса</p>
                        <h3 style="margin: 4px 0 0; font-size: 2.2rem; color: #966EBD;">{{ $stats['total_entries'] ?? $survey->entries()->count() }}</h3>
                    </div>
                    <span class="badge badge-purple" style="font-size: 0.85rem;">Базовая статистика</span>
                </div>
            </div>

            <div class="pro-paywall-card glass-card">
                <div class="paywall-badge-row">
                    <span class="badge badge-gold">SurveyHub Pro</span>
                    <span class="paywall-price-pill">299 ₽ / 30 дней</span>
                </div>
                <h2>Расширенная аналитика, ИИ-отчет GigaChat и экспорт доступны в Pro</h2>
                <p class="paywall-desc">
                    Подключите подписку SurveyHub Pro, чтобы разблокировать профессиональные инструменты анализа результатов вашего опроса:
                </p>
                <div class="paywall-features-grid">
                    <div class="paywall-feature-item">
                        <span class="feature-icon">📈</span>
                        <div>
                            <strong>График динамики по дням</strong>
                            <p>Интерактивный график активности и пиковых дней прохождений</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon">⏱️</span>
                        <div>
                            <strong>Доходимость и среднее время</strong>
                            <p>Точные метрики времени заполнения и процента завершения</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon">🤖</span>
                        <div>
                            <strong>ИИ-аналитика от GigaChat</strong>
                            <p>Глубокие выводы, тренды и персональные рекомендации нейросети</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon">📥</span>
                        <div>
                            <strong>Выгрузка отчетов (Excel, CSV, PDF)</strong>
                            <p>Экспорт полных ответов и сводных таблиц в один клик</p>
                        </div>
                    </div>
                </div>
                <div class="paywall-cta-row">
                    <a href="{{ route('billing.index') }}" class="nav-link1 paywall-btn">
                        Подключить SurveyHub Pro — 299 ₽ / мес →
                    </a>
                    <span class="paywall-hint">Активация через ЮKassa или с партнерского баланса</span>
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

                        @if($question->isChoice())
                            <select onchange="updateChartType('chart-{{ $question->id }}', this.value, {{ $question->id }})"
                                    class="chart-select">
                                <option value="bar">Гистограмма</option>
                                <option value="pie">Круговая</option>
                                <option value="doughnut">Пончик</option>
                            </select>
                        @else
                            <span class="badge">
                                {{ $question->type === 'text_input' ? 'Текстовые ответы' : 'Загруженные файлы' }}
                            </span>
                        @endif
                    </div>

                    @if($question->isChoice())
                        <div style="position: relative; height: 250px;">
                            <canvas id="chart-{{ $question->id }}"></canvas>
                        </div>
                    @elseif($question->type === 'text_input')
                        <div class="text-answers-list">
                            @forelse($question->answers as $answer)
                                <div class="text-answer-item">
                                    <div>
                                        <div>{{ $answer->value }}</div>
                                        <div class="answer-date">{{ $answer->surveyEntry?->user?->name ?? 'Гость' }}</div>
                                    </div>
                                    <div class="answer-date">{{ $answer->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                            @empty
                                <p class="no-answers">Нет ответов</p>
                            @endforelse
                        </div>
                    @elseif($question->type === 'file_upload')
                        @if($isCreator || auth()->user()?->is_admin)
                            <div class="file-answers-list">
                                @forelse($question->answers as $answer)
                                    <div class="file-answer-item">
                                        <a href="{{ route('surveys.download', $answer) }}" class="file-link">
                                            Скачать файл ({{ basename($answer->value) }})
                                        </a>
                                        <div class="answer-date">
                                            {{ $answer->surveyEntry?->user?->name ?? 'Гость' }} • {{ $answer->created_at->format('d.m.Y H:i') }}
                                        </div>
                                    </div>
                                @empty
                                    <p class="no-answers">Нет загруженных файлов</p>
                                @endforelse
                            </div>
                        @else
                            <p class="no-answers">Загружено файлов: {{ $question->answers->count() }}. Скачивание доступно только автору опроса.</p>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        @if(($isCreator || auth()->user()?->is_admin) && $hasProAccess)
            <div class="export-card">
                Экспорт результатов:
                <div>
                    <a href="{{ route('surveys.export', ['survey' => $survey, 'format' => 'xlsx']) }}" class="nav-link1">
                        Excel
                    </a>
                    <a href="{{ route('surveys.export', ['survey' => $survey, 'format' => 'csv']) }}" class="nav-link2">
                        CSV
                    </a>
                    <a href="{{ route('surveys.export', ['survey' => $survey, 'format' => 'pdf']) }}" class="nav-link1">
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
                surveyId,
                status: initialStatus || 'idle',
                reportText: @json($survey->ai_report ?? ''),
                errorMessage: @json($survey->ai_report_error ?? ''),
                pollInterval: null,
                pollAttempts: 0,
                maxPollAttempts: 45,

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
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            }
                        });

                        const data = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            throw new Error(data.message || data.error || 'Ошибка запуска генерации');
                        }

                        if (data.status === 'completed') {
                            this.status = 'completed';
                            this.reportText = data.report || '';
                            if (this.pollInterval) clearInterval(this.pollInterval);
                        } else if (data.status === 'failed') {
                            this.status = 'failed';
                            this.errorMessage = data.error || data.message || 'Ошибка генерации отчета';
                            if (this.pollInterval) clearInterval(this.pollInterval);
                        } else if (data.status === 'pending') {
                            this.startPolling();
                        }
                    } catch (err) {
                        this.status = 'failed';
                        this.errorMessage = err.message || 'Не удалось отправить запрос.';
                        if (this.pollInterval) clearInterval(this.pollInterval);
                    }
                },

                startPolling() {
                    if (this.pollInterval) clearInterval(this.pollInterval);
                    this.pollAttempts = 0;

                    this.pollInterval = setInterval(async () => {
                        this.pollAttempts++;
                        if (this.pollAttempts > this.maxPollAttempts) {
                            clearInterval(this.pollInterval);
                            this.status = 'failed';
                            this.errorMessage = 'Превышено время ожидания генерации отчета. Проверьте, запущен ли обработчик очередей (queue:work), и попробуйте снова.';
                            return;
                        }

                        try {
                            const res = await fetch(`/surveys/${this.surveyId}/ai-report-status`);
                            if (!res.ok) {
                                clearInterval(this.pollInterval);
                                this.status = 'failed';
                                this.errorMessage = 'Ошибка сервера при проверке статуса отчета.';
                                return;
                            }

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
            };
        }
    </script>
</x-app-layout>
