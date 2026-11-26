<x-app-layout>
    <div class="results-container">
        <div class="stat-card">
            @php
                if (request('from') === 'admin') {
                    $backUrl = route('admin.surveys');
                } elseif (request('from') === 'my') {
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
                    <div class="stat-subtext">
                        Медиана: {{ $stats['median_time'] ?? '00:00' }} • Мин: {{ $stats['min_time'] ?? '00:00' }} • Макс: {{ $stats['max_time'] ?? '00:00' }}
                    </div>
                </div>
                <div class="stat-card">
                    <h3>{{ $stats['authorized_percent'] ?? 0 }}%</h3>
                    <p>Аудитория</p>
                    <div class="stat-subtext">
                        Авторизованные: {{ $stats['authorized_entries'] ?? 0 }} • Гости: {{ $stats['guest_entries'] ?? 0 }} • Верифицировано (≥5с): {{ $stats['verified_entries'] ?? 0 }}
                    </div>
                    <div class="audience-bar">
                        <div class="audience-bar-auth" style="width: {{ $stats['authorized_percent'] ?? 0 }}%;"></div>
                    </div>
                </div>
            </div>

            <div class="pro-charts-row">
                <div class="stat-card">
                    <p style="font-weight: 700; margin-bottom: 10px;">Активность по дням</p>
                    <div style="position: relative; height: 260px;">
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="chart-header" style="margin-bottom: 10px;">
                        <p style="font-weight: 700; margin: 0;">Распределение времени прохождения</p>
                        <select class="chart-select" onchange="updateDurationChartType(this.value)">
                            <option value="bar">Гистограмма</option>
                            <option value="pie">Круговая</option>
                            <option value="doughnut">Пончик</option>
                        </select>
                    </div>
                    <div style="position: relative; height: 260px;">
                        <canvas id="durationChart"></canvas>
                    </div>
                </div>
            </div>

            @if($survey->isBranched() && !empty($stats['branch_funnel']))
                <div class="stat-card branch-funnel-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                        <h3 style="margin: 0;">Воронка прохождения веток</h3>
                        <span class="badge badge-purple">Ветвящийся опрос</span>
                    </div>
                    <p class="section-description" style="margin-bottom: 14px; font-size: 0.9rem;">
                        Доходимость респондентов до каждого шага сценария в зависимости от логических переходов
                    </p>
                    <div class="funnel-list">
                        @foreach($stats['branch_funnel'] as $step)
                            <div class="funnel-row">
                                <div class="funnel-row-header">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span class="funnel-step-badge">Вопрос {{ $step['number'] }}</span>
                                        <span class="funnel-question-title">{{ $step['title'] }}</span>
                                    </div>
                                    <span class="funnel-count">
                                        <strong>{{ $step['reached_count'] }}</strong> чел. ({{ $step['reached_percent'] }}%)
                                    </span>
                                </div>
                                <div class="funnel-bar-track">
                                    <div class="funnel-bar-fill" style="width: {{ $step['reached_percent'] }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($entries && $entries->isNotEmpty())
                <div class="stat-card entries-table-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
                        <div>
                            <h3 style="margin: 0;">Ответы по участникам</h3>
                            <p class="section-description" style="margin-top: 4px; font-size: 0.88rem;">
                                Индивидуальные анкеты респондентов с временем прохождения и переходом к подробным ответам
                            </p>
                        </div>
                        <span class="badge badge-purple">Всего анкет: {{ $entries->total() }}</span>
                    </div>

                    <div class="admin-table-wrapper" style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Участник</th>
                                    <th>Дата</th>
                                    <th>Время прохождения</th>
                                    <th>Ответов</th>
                                    <th style="text-align: right;">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($entries as $entry)
                                    <tr>
                                        <td>
                                            @if($entry->user)
                                                <a href="{{ route('user.profile', $entry->user) }}"
                                                   style="font-weight: 700; color: {{ $entry->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                                                    {{ $entry->user->name }}
                                                </a>
                                            @else
                                                <span style="color: var(--text-muted); font-weight: 500;">Гость</span>
                                            @endif
                                        </td>
                                        <td style="font-size: 0.85rem; color: var(--text-secondary);">
                                            {{ $entry->created_at->format('d.m.Y H:i') }}
                                        </td>
                                        <td style="font-size: 0.88rem; font-weight: 600;">
                                            @if($entry->duration)
                                                {{ $entry->duration >= 3600 ? gmdate('H:i:s', $entry->duration) : gmdate('i:s', $entry->duration) }}
                                            @else
                                                <span style="color: var(--text-muted);">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-purple">{{ $entry->answers_count }}</span>
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('surveys.entry', ['entry' => $entry->id, 'from' => 'results']) }}" class="nav-link2" style="font-size: 0.82rem; padding: 4px 10px; display: inline-block;">
                                                Смотреть анкету
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top: 14px;">
                        @include('partials.pagination', ['items' => $entries])
                    </div>
                </div>
            @endif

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
                            <strong>Динамика по дням и распределение времени</strong>
                            <p>Интерактивные графики активности и гистограмма времени прохождения</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon">⏱️</span>
                        <div>
                            <strong>Доходимость, среднее время и медиана</strong>
                            <p>Точные метрики времени заполнения, разброс мин/макс и процент завершения</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon">🔀</span>
                        <div>
                            <strong>Воронка прохождения веток</strong>
                            <p>Наглядный анализ конверсии шагов и ветвлений сценария опроса</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon">👥</span>
                        <div>
                            <strong>Аудитория и реестр анкет</strong>
                            <p>Сегментация гостей/авторизованных и детальный просмотр ответов каждого участника</p>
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
                Вы просматриваете публичные результаты — отображается только обезличенная статистика по вопросам с выбором вариантов. Текстовые ответы, загруженные файлы и полная аналитика доступны только автору опроса.
            </div>
        @endif

        <div class="results-grid">
            @forelse($survey->questions as $question)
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
                        @elseif($canManage)
                            <span class="badge">
                                {{ $question->type === 'text_input' ? 'Текстовые ответы' : 'Загруженные файлы' }}
                            </span>
                        @endif
                    </div>

                    @if($question->isChoice())
                        <div style="position: relative; height: 250px;">
                            <canvas id="chart-{{ $question->id }}"></canvas>
                        </div>
                    @elseif($canManage && $question->type === 'text_input')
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
                    @elseif($canManage && $question->type === 'file_upload')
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
                    @endif
                </div>
            @empty
                <div class="stat-card" style="grid-column: 1 / -1;">
                    В этом опросе нет вопросов с диаграммами. Текстовые ответы и загруженные файлы скрыты в целях конфиденциальности и доступны только автору.
                </div>
            @endforelse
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
                peak_counts: @json($stats['peak_counts'] ?? []),
                duration_buckets_labels: @json($stats['duration_buckets_labels'] ?? []),
                duration_buckets_data: @json($stats['duration_buckets_data'] ?? [])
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
