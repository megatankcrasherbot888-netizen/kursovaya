<x-app-layout>
    <div class="results-container">
        @php
            if (request('from') === 'admin') {
                $backUrl = route('admin.surveys');
            } elseif (request('from') === 'taken' && Auth::check()) {
                $backUrl = route('user.profile', [Auth::user(), 'tab' => 'taken']);
            } elseif (request('from') === 'my' || request('from_profile')) {
                $backUrl = route('user.profile', $survey->user);
            } elseif (request('my')) {
                $backUrl = route('surveys.index', ['my' => 1]);
            } else {
                $backUrl = route('surveys.index');
            }
        @endphp

        <div class="stat-card results-header-card">
            <div>
                <h1 style="font-size: 1.35rem; font-weight: 700;">{{ $survey->title }}</h1>
                <div class="results-header-meta">
                    <span>Результаты опроса</span>
                    <span class="meta-sep">·</span>
                    @php
                        $resAuthorIsAdmin = (bool) $survey->user->is_admin;
                        $resAuthorIsPro = !$resAuthorIsAdmin && $survey->user->hasPro();
                    @endphp
                    <span class="author-inline-wrap">
                        Автор:
                        <a href="{{ route('user.profile', $survey->user) }}"
                           class="author-link {{ $resAuthorIsAdmin ? 'user-name-admin is-admin' : ($resAuthorIsPro ? 'user-name-pro is-pro' : '') }}">
                            {{ $survey->user->name }}
                        </a>
                        @if($resAuthorIsAdmin)
                            <span class="badge-admin">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                Админ
                            </span>
                        @elseif($resAuthorIsPro)
                            <span class="badge-pro">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                                ПРО
                            </span>
                        @endif
                    </span>
                    <span class="meta-sep">·</span>
                    <span class="tabular-nums">
                        Начало: {{ $survey->start_date ? $survey->start_date->format('d.m.Y H:i') : '—' }}
                    </span>
                </div>
            </div>
            <div class="results-header-actions">
                <button type="button"
                        id="live-toggle-btn"
                        class="live-toggle-btn is-live"
                        aria-pressed="true"
                        title="Автообновление результатов каждые 5 секунд">
                    <span class="live-dot" aria-hidden="true"></span>
                    <span>Онлайн</span>
                </button>
                @if($canManage)
                    <button type="button"
                            class="nav-link2 js-open-share"
                            data-share-url="{{ route('surveys.show', $survey) }}"
                            data-share-title="{{ $survey->title }}"
                            data-share-id="{{ $survey->id }}">
                        <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
                        Поделиться
                    </button>
                @endif
                <a href="{{ $backUrl }}" class="nav-link2">← Назад</a>
            </div>
        </div>

        @if($hasProAccess)
            @php
                $preserveParams = array_filter([
                    'from' => request('from'),
                    'from_profile' => request('from_profile'),
                    'my' => request('my'),
                ], fn ($v) => $v !== null && $v !== '');
                $resetFilterUrl = route('surveys.results', array_merge(['survey' => $survey->id], $preserveParams));
            @endphp

            <form method="GET" action="{{ route('surveys.results', $survey) }}" id="results-filter-form" class="results-filter-bar">
                @if(request('from'))
                    <input type="hidden" name="from" value="{{ request('from') }}">
                @endif
                @if(request('from_profile'))
                    <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">
                @endif
                @if(request('my'))
                    <input type="hidden" name="my" value="{{ request('my') }}">
                @endif
                <input type="hidden" name="segment" id="results-segment-input" value="{{ $segment ?? 'all' }}">

                <div class="filter-segments-group" role="group" aria-label="Сегмент аудитории">
                    <button type="button" class="filter-seg-btn {{ ($segment ?? 'all') === 'all' ? 'active' : '' }}" data-segment="all">Все</button>
                    <button type="button" class="filter-seg-btn {{ ($segment ?? 'all') === 'authorized' ? 'active' : '' }}" data-segment="authorized">Авторизованные</button>
                    <button type="button" class="filter-seg-btn {{ ($segment ?? 'all') === 'guest' ? 'active' : '' }}" data-segment="guest">Гости</button>
                    <button type="button" class="filter-seg-btn {{ ($segment ?? 'all') === 'verified' ? 'active' : '' }}" data-segment="verified">Верифицированные</button>
                </div>

                <div class="filter-cross-group">
                    <select name="filter_q" id="results-filter-q" class="chart-select filter-select" aria-label="Вопрос для среза">
                        <option value="">Срез по вопросу...</option>
                        @foreach($filterableQuestions ?? [] as $fq)
                            <option value="{{ $fq['id'] }}" {{ (int) ($filterQuestionId ?? 0) === (int) $fq['id'] ? 'selected' : '' }}>
                                {{ \Illuminate\Support\Str::limit($fq['title'], 42) }}
                            </option>
                        @endforeach
                    </select>

                    <select name="filter_val" id="results-filter-val" class="chart-select filter-select" aria-label="Ответ для среза" {{ empty($filterQuestionId) ? 'disabled' : '' }}>
                        <option value="">Выберите ответ...</option>
                    </select>

                    <button type="submit" class="nav-link1 btn-sm">Применить</button>

                    @if($isFilterActive ?? false)
                        <a href="{{ $resetFilterUrl }}" class="nav-link2 btn-sm">Сбросить</a>
                    @endif
                </div>
            </form>

            @if($isFilterActive ?? false)
                <div class="filter-active-banner">
                    <span>
                        Активный срез: показано
                        <strong class="tabular-nums" data-live-stat="total_entries_inline">{{ $stats['total_entries'] ?? 0 }}</strong>
                        из
                        <strong class="tabular-nums" data-live-stat="unfiltered_total_entries">{{ $stats['unfiltered_total_entries'] ?? 0 }}</strong>
                        анкет
                    </span>
                    <a href="{{ $resetFilterUrl }}" class="filter-reset-link">Сбросить фильтр</a>
                </div>
            @endif

            <div class="stats-grid">
                <div class="stat-card kpi-stat-card">
                    <span class="kpi-stat-label">Участников</span>
                    <h3 data-live-stat="total_entries">{{ $stats['total_entries'] ?? 0 }}</h3>
                    <div class="stat-subtext">
                        @if($isFilterActive ?? false)
                            По текущему срезу (всего: <span class="tabular-nums" data-live-stat="unfiltered_total_entries">{{ $stats['unfiltered_total_entries'] ?? 0 }}</span>)
                        @else
                            Всего заполненных анкет
                        @endif
                    </div>
                </div>
                <div class="stat-card kpi-stat-card">
                    <span class="kpi-stat-label">Доходимость</span>
                    <h3 data-live-stat="completion_rate">{{ $stats['completion_rate'] ?? '0%' }}</h3>
                    <div class="stat-subtext">Завершили до конца</div>
                </div>
                <div class="stat-card kpi-stat-card">
                    <span class="kpi-stat-label">Среднее время</span>
                    <h3 data-live-stat="avg_time">{{ $stats['avg_time'] ?? '00:00' }}</h3>
                    <div class="stat-subtext tabular-nums" data-live-stat="median_min_max">
                        Медиана: {{ $stats['median_time'] ?? '00:00' }} · Мин: {{ $stats['min_time'] ?? '00:00' }} · Макс: {{ $stats['max_time'] ?? '00:00' }}
                    </div>
                </div>
                <div class="stat-card kpi-stat-card">
                    <span class="kpi-stat-label">Аудитория</span>
                    <h3 data-live-stat="authorized_percent">{{ $stats['authorized_percent'] ?? 0 }}%</h3>
                    <div class="stat-subtext tabular-nums" data-live-stat="audience_sub">
                        Авторизованные: {{ $stats['authorized_entries'] ?? 0 }} · Гости: {{ $stats['guest_entries'] ?? 0 }} · Верифицировано (≥5с): {{ $stats['verified_entries'] ?? 0 }}
                    </div>
                    <div class="audience-bar">
                        <div class="audience-bar-auth" data-live-stat="audience_bar_width" style="width: {{ $stats['authorized_percent'] ?? 0 }}%;"></div>
                    </div>
                </div>
            </div>

            <div class="pro-charts-row">
                <div class="chart-card">
                    <div class="chart-header">
                        <h4 class="chart-title">Активность по дням</h4>
                        <div class="chart-header-controls">
                            <button type="button"
                                    class="chart-download-btn"
                                    title="Скачать график (PNG)"
                                    aria-label="Скачать график (PNG)"
                                    data-download-chart="peakChart"
                                    data-chart-title="Активность по дням"
                                    data-chart-filename="activity-by-day-survey-{{ $survey->id }}">
                                <svg class="ui-icon-sm" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="peakChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <h4 class="chart-title">Распределение времени прохождения</h4>
                        <div class="chart-header-controls">
                            <select class="chart-select" onchange="updateDurationChartType(this.value)">
                                <option value="bar">Гистограмма</option>
                                <option value="pie">Круговая</option>
                                <option value="doughnut">Пончик</option>
                            </select>
                            <button type="button"
                                    class="chart-download-btn"
                                    title="Скачать график (PNG)"
                                    aria-label="Скачать график (PNG)"
                                    data-download-chart="durationChart"
                                    data-chart-title="Распределение времени прохождения"
                                    data-chart-filename="duration-survey-{{ $survey->id }}">
                                <svg class="ui-icon-sm" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="durationChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="{{ ($survey->isBranched() && !empty($stats['branch_funnel'])) ? 'pro-charts-row' : '' }}">
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <h4 class="chart-title">Активность по времени суток</h4>
                            <span class="badge badge-purple" style="margin-top: 6px;" data-live-stat="peak_time_of_day">
                                Пик: {{ $stats['peak_time_of_day'] ?? '—' }}
                            </span>
                        </div>
                        <div class="chart-header-controls">
                            <select class="chart-select" onchange="updateTimeOfDayChartType(this.value)">
                                <option value="bar">Гистограмма</option>
                                <option value="pie">Круговая</option>
                                <option value="doughnut">Пончик</option>
                            </select>
                            <button type="button"
                                    class="chart-download-btn"
                                    title="Скачать график (PNG)"
                                    aria-label="Скачать график (PNG)"
                                    data-download-chart="timeOfDayChart"
                                    data-chart-title="Активность по времени суток"
                                    data-chart-filename="time-of-day-survey-{{ $survey->id }}">
                                <svg class="ui-icon-sm" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="chart-canvas-wrap">
                        <canvas id="timeOfDayChart"></canvas>
                    </div>
                </div>

                @if($survey->isBranched() && !empty($stats['branch_funnel']))
                    <div class="stat-card branch-funnel-card">
                        <div class="section-title-row">
                            <div>
                                <h2>Воронка прохождения веток</h2>
                                <p class="section-description">
                                    Доходимость респондентов до каждого шага сценария в зависимости от логических переходов
                                </p>
                            </div>
                            <span class="badge badge-purple">Ветвящийся опрос</span>
                        </div>
                        <div class="funnel-list">
                            @foreach($stats['branch_funnel'] as $step)
                                <div class="funnel-row">
                                    <div class="funnel-row-header">
                                        <div class="survey-title-row">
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
            </div>

            @if($entries && $entries->isNotEmpty())
                <div class="stat-card entries-table-card">
                    <div class="section-title-row">
                        <div>
                            <h2>Ответы по участникам</h2>
                            <p class="section-description">
                                Индивидуальные анкеты респондентов с временем прохождения и переходом к подробным ответам
                            </p>
                        </div>
                        <span class="badge badge-purple tabular-nums">Всего анкет: {{ $entries->total() }}</span>
                    </div>

                    <div class="admin-table-wrapper">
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
                                                @php
                                                    $entIsAdmin = (bool) $entry->user->is_admin;
                                                    $entIsPro = !$entIsAdmin && $entry->user->hasPro();
                                                @endphp
                                                <a href="{{ route('user.profile', $entry->user) }}"
                                                   class="author-link {{ $entIsAdmin ? 'user-name-admin is-admin' : ($entIsPro ? 'user-name-pro is-pro' : '') }}">
                                                    {{ $entry->user->name }}
                                                </a>
                                            @else
                                                <span class="text-muted">Гость</span>
                                            @endif
                                        </td>
                                        <td class="text-secondary cell-nowrap">
                                            {{ $entry->created_at->format('d.m.Y H:i') }}
                                        </td>
                                        <td class="cell-nowrap" style="font-weight: 500;">
                                            @if($entry->duration)
                                                {{ $entry->duration >= 3600 ? gmdate('H:i:s', $entry->duration) : gmdate('i:s', $entry->duration) }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-purple">{{ $entry->answers_count }}</span>
                                        </td>
                                        <td style="text-align: right;" class="cell-nowrap">
                                            <a href="{{ route('surveys.entry', ['entry' => $entry->id, 'from' => 'results']) }}" class="nav-link2 btn-sm">
                                                Смотреть анкету
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @include('partials.pagination', ['items' => $entries])
                </div>
            @endif

            <div class="ai-report-card stat-card"
                 x-data="aiReportManager({{ $survey->id }}, '{{ $survey->ai_report_status ?? 'idle' }}')"
                 x-init="init()">

                <div class="section-title-row" style="margin-bottom: 0; align-items: center;">
                    <h2>ИИ-Аналитика и Отчет</h2>

                    <button type="button"
                            class="nav-link1"
                            @click="startGeneration()"
                            :disabled="status === 'pending'">
                        <template x-if="status === 'pending'">
                            <span><span class="ai-spinner"></span> Генерируется...</span>
                        </template>
                        <template x-if="status !== 'pending'">
                            <span x-text="status === 'completed' ? 'Перегенерировать отчет' : 'Сгенерировать ИИ-отчет'"></span>
                        </template>
                    </button>
                </div>

                <div x-show="status === 'pending'" class="status-message" style="margin-top: 14px;">
                    <span class="ai-spinner"></span> Идет анализ данных и формирование отчета с помощью ИИ. Это может занять до 1–2 минут...
                </div>

                <div x-show="status === 'failed'" class="error-alert" style="margin-top: 14px;">
                    <strong>Произошла ошибка:</strong>
                    <p x-text="errorMessage" style="margin-top: 4px;"></p>
                </div>

                <div x-show="status === 'completed' && reportText" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-subtle);">
                    <div class="report-content" x-html="reportText"></div>
                </div>
            </div>
        @elseif($isCreator || auth()->user()?->is_admin)
            <div class="stat-card" style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                <div>
                    <span class="kpi-stat-label">Всего участников опроса</span>
                    <h3 class="tabular-nums" data-live-stat="basic_total_entries" style="margin-top: 4px; color: var(--brand-purple-text);">{{ $stats['total_entries'] ?? $survey->entries()->count() }}</h3>
                </div>
                <span class="badge badge-purple">Базовая статистика</span>
            </div>

            <div class="pro-paywall-card">
                <div class="paywall-badge-row">
                    <span class="badge badge-gold">Бланк Про</span>
                    <span class="paywall-price-pill">299 ₽ / 30 дней</span>
                </div>
                <h2>Расширенная аналитика, ИИ-отчет GigaChat и экспорт доступны в Бланк Про</h2>
                <p class="paywall-desc">
                    Подключите подписку Бланк Про, чтобы разблокировать профессиональные инструменты анализа результатов вашего опроса:
                </p>
                <div class="paywall-features-grid">
                    <div class="paywall-feature-item">
                        <span class="feature-icon-box" aria-hidden="true">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
                        </span>
                        <div>
                            <strong>Динамика по дням и распределение времени</strong>
                            <p>Интерактивные графики активности и гистограмма времени прохождения</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon-box" aria-hidden="true">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <div>
                            <strong>Доходимость, среднее время и медиана</strong>
                            <p>Точные метрики времени заполнения, разброс мин/макс и процент завершения</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon-box" aria-hidden="true">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="18" r="3"/><circle cx="6" cy="6" r="3"/><path d="M6 21V9a9 9 0 0 0 9 9"/></svg>
                        </span>
                        <div>
                            <strong>Воронка прохождения веток</strong>
                            <p>Наглядный анализ конверсии шагов и ветвлений сценария опроса</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon-box" aria-hidden="true">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <div>
                            <strong>Аудитория и реестр анкет</strong>
                            <p>Сегментация гостей/авторизованных и детальный просмотр ответов каждого участника</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon-box" aria-hidden="true">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/><path d="M19 3v4"/><path d="M21 5h-4"/></svg>
                        </span>
                        <div>
                            <strong>ИИ-аналитика от GigaChat</strong>
                            <p>Глубокие выводы, тренды и персональные рекомендации нейросети</p>
                        </div>
                    </div>
                    <div class="paywall-feature-item">
                        <span class="feature-icon-box" aria-hidden="true">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                        </span>
                        <div>
                            <strong>Выгрузка отчетов (Excel, CSV, PDF)</strong>
                            <p>Экспорт полных ответов и сводных таблиц в один клик</p>
                        </div>
                    </div>
                </div>
                <div class="paywall-cta-row">
                    <a href="{{ route('billing.index') }}" class="nav-link1">
                        Подключить Бланк Про — 299 ₽ / мес →
                    </a>
                    <span class="paywall-hint">Безопасная оплата через ЮKassa (карта, СБП, ЮMoney)</span>
                </div>
            </div>
        @else
            <div class="stat-card">
                Вы просматриваете публичные результаты — отображается только обезличенная статистика по вопросам с выбором вариантов и шкалой оценки. Текстовые ответы, загруженные файлы и полная аналитика доступны только автору опроса.
            </div>
        @endif

        <div class="results-grid">
            @forelse($survey->questions as $question)
                <div class="chart-card">
                    <div class="chart-header">
                        <h4 class="chart-title">{{ $loop->iteration }}. {{ $question->title }}</h4>

                        @if($question->isChoice() || $question->isRating())
                            <div class="chart-header-controls">
                                <select onchange="updateChartType('chart-{{ $question->id }}', this.value, {{ $question->id }})"
                                        class="chart-select">
                                    <option value="bar">Гистограмма</option>
                                    <option value="pie">Круговая</option>
                                    <option value="doughnut">Пончик</option>
                                </select>
                                <button type="button"
                                        class="chart-download-btn"
                                        title="Скачать график (PNG)"
                                        aria-label="Скачать график (PNG)"
                                        data-download-chart="chart-{{ $question->id }}"
                                        data-chart-title="{{ $question->title }}"
                                        data-chart-filename="question-{{ $loop->iteration }}-survey-{{ $survey->id }}">
                                    <svg class="ui-icon-sm" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                                </button>
                            </div>
                        @elseif($canManage)
                            <span class="badge">
                                {{ $question->type === 'text_input' ? 'Текстовые ответы' : 'Загруженные файлы' }}
                            </span>
                        @endif
                    </div>

                    @if($question->isChoice())
                        <div class="chart-canvas-wrap">
                            <canvas id="chart-{{ $question->id }}"></canvas>
                        </div>
                    @elseif($question->isRating())
                        @php
                            $ratingSummary = $chartsData[$question->id]['rating_summary'] ?? [
                                'average' => 0,
                                'median' => 0,
                                'nps' => 0,
                                'promoters_pct' => 0,
                                'passives_pct' => 0,
                                'detractors_pct' => 0,
                                'total' => 0,
                            ];
                            $npsVal = (int) $ratingSummary['nps'];
                            $npsClass = $npsVal >= 30 ? 'nps-good' : ($npsVal >= 0 ? 'nps-mid' : 'nps-bad');
                        @endphp
                        <div class="rating-summary-panel" data-live-rating-panel="{{ $question->id }}">
                            <div class="rating-metrics-row">
                                <div class="rating-metric-pill">
                                    <span class="rating-metric-label">Средний балл</span>
                                    <strong class="rating-metric-value tabular-nums" data-live-rating-avg="{{ $question->id }}">{{ number_format((float) $ratingSummary['average'], 1, '.', '') }} / 10</strong>
                                </div>
                                <div class="rating-metric-pill">
                                    <span class="rating-metric-label">Медиана</span>
                                    <strong class="rating-metric-value tabular-nums" data-live-rating-median="{{ $question->id }}">{{ $ratingSummary['median'] }}</strong>
                                </div>
                                <div class="rating-metric-pill" title="Индекс лояльности NPS = % Промоутеров (9–10) − % Критиков (1–6)">
                                    <span class="rating-metric-label">NPS</span>
                                    <strong class="rating-nps-badge {{ $npsClass }} tabular-nums" data-live-rating-nps="{{ $question->id }}">{{ $npsVal > 0 ? '+' . $npsVal : $npsVal }}</strong>
                                </div>
                            </div>

                            <div class="nps-bar-wrap" title="Критики (1–6): {{ $ratingSummary['detractors_pct'] }}% · Нейтралы (7–8): {{ $ratingSummary['passives_pct'] }}% · Промоутеры (9–10): {{ $ratingSummary['promoters_pct'] }}%">
                                <div class="nps-bar-track">
                                    <div class="nps-seg-detractors" data-live-rating-bar-det="{{ $question->id }}" style="width: {{ $ratingSummary['detractors_pct'] }}%;"></div>
                                    <div class="nps-seg-passives" data-live-rating-bar-pas="{{ $question->id }}" style="width: {{ $ratingSummary['passives_pct'] }}%;"></div>
                                    <div class="nps-seg-promoters" data-live-rating-bar-pro="{{ $question->id }}" style="width: {{ $ratingSummary['promoters_pct'] }}%;"></div>
                                </div>
                                <div class="nps-bar-legend tabular-nums">
                                    <span class="nps-leg-item"><i class="nps-dot nps-dot-detractors"></i><span data-live-rating-leg-det="{{ $question->id }}">Критики (1–6) {{ $ratingSummary['detractors_pct'] }}%</span></span>
                                    <span class="nps-leg-item"><i class="nps-dot nps-dot-passives"></i><span data-live-rating-leg-pas="{{ $question->id }}">Нейтралы (7–8) {{ $ratingSummary['passives_pct'] }}%</span></span>
                                    <span class="nps-leg-item"><i class="nps-dot nps-dot-promoters"></i><span data-live-rating-leg-pro="{{ $question->id }}">Промоутеры (9–10) {{ $ratingSummary['promoters_pct'] }}%</span></span>
                                </div>
                            </div>
                        </div>

                        <div class="chart-canvas-wrap chart-canvas-wrap-rating">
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
                                        {{ $answer->surveyEntry?->user?->name ?? 'Гость' }} · {{ $answer->created_at->format('d.m.Y H:i') }}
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
                <span>Экспорт результатов:</span>
                <div class="export-actions">
                    <a href="{{ route('surveys.export', ['survey' => $survey, 'format' => 'xlsx']) }}" class="nav-link1 btn-sm">
                        Excel
                    </a>
                    <a href="{{ route('surveys.export', ['survey' => $survey, 'format' => 'csv']) }}" class="nav-link2 btn-sm">
                        CSV
                    </a>
                    <a href="{{ route('surveys.export', ['survey' => $survey, 'format' => 'pdf']) }}" class="nav-link1 btn-sm">
                        PDF
                    </a>
                </div>
            </div>
        @endif
    </div>

    @php
        $liveParams = array_filter([
            'segment' => ($hasProAccess && ($segment ?? 'all') !== 'all') ? $segment : null,
            'filter_q' => ($hasProAccess && !empty($filterQuestionId)) ? $filterQuestionId : null,
            'filter_val' => ($hasProAccess && $filterValue !== null && $filterValue !== '') ? $filterValue : null,
        ], fn ($v) => $v !== null && $v !== '');
        $liveUrl = route('surveys.results.live', ['survey' => $survey->id] + $liveParams);
        $initialTotalEntries = $hasProAccess
            ? (int) ($stats['total_entries'] ?? 0)
            : (int) ($stats['total_entries'] ?? $survey->entries()->count());
        $initialLatestEntryId = $latestEntryId ?? null;
    @endphp
    <script>
        window.resultsConfig = {
            chartsData: @json($chartsData),
            stats: {
                peak_dates: @json($stats['peak_dates'] ?? []),
                peak_counts: @json($stats['peak_counts'] ?? []),
                duration_buckets_labels: @json($stats['duration_buckets_labels'] ?? []),
                duration_buckets_data: @json($stats['duration_buckets_data'] ?? []),
                time_of_day_labels: @json($stats['time_of_day_labels'] ?? []),
                time_of_day_data: @json($stats['time_of_day_data'] ?? [])
            },
            liveUrl: @json($liveUrl),
            totalEntries: @json($initialTotalEntries),
            latestEntryId: @json($initialLatestEntryId),
            hasProAccess: @json($hasProAccess),
            isFilterActive: @json($isFilterActive ?? false),
            filterableQuestions: @json($filterableQuestions ?? []),
            currentFilterQ: @json($filterQuestionId ?? null),
            currentFilterVal: @json($filterValue ?? null)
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
