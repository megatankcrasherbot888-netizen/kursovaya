<x-app-layout>
    <div class="billing-container">

        <div class="billing-header">
            <div>
                <span class="badge badge-purple" style="margin-bottom: 8px;">Монетизация и подписка</span>
                <h1>Управление подпиской и доходом</h1>
                <p class="billing-subtitle">
                    Премиум-возможности аналитики SurveyHub Pro и партнерская программа вознаграждения авторов
                </p>
            </div>
        </div>

        @if(session('success'))
            <div class="status-message">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="warning-message">
                {{ session('warning') }}
            </div>
        @endif

        @if(session('error'))
            <div class="error-message">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="error-message">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Верхняя сетка: Pro-подписка и Партнерский баланс --}}
        <div class="billing-top-grid">

            {{-- Карточка 1: Тариф SurveyHub Pro --}}
            <div class="billing-card glass-card">
                <div class="billing-card-header">
                    <div>
                        <span class="badge badge-gold">Тариф</span>
                        <h2>SurveyHub Pro</h2>
                    </div>
                    <div class="billing-price-tag">
                        <span class="price-value">{{ number_format($proPrice, 0, ',', ' ') }} ₽</span>
                        <span class="price-period">/ {{ $proDurationDays }} дней</span>
                    </div>
                </div>

                <div class="billing-status-box">
                    <span class="status-box-label">Текущий статус:</span>
                    @if($user->is_admin)
                        <span class="badge badge-purple">Безлимитный доступ (Администратор)</span>
                    @elseif($hasPro)
                        <span class="badge badge-success">Активен до {{ $user->pro_expires_at?->format('d.m.Y H:i') }}</span>
                    @else
                        <span class="badge badge-muted">Бесплатный тариф</span>
                    @endif
                </div>

                <ul class="pro-features-list">
                    <li>
                        <span class="feature-check">✓</span>
                        <span><strong>ИИ-аналитика и рекомендации</strong> от нейросети GigaChat</span>
                    </li>
                    <li>
                        <span class="feature-check">✓</span>
                        <span><strong>Расширенная статистика</strong> (доходимость, среднее время и медиана, график динамики)</span>
                    </li>
                    <li>
                        <span class="feature-check">✓</span>
                        <span><strong>Воронка прохождения веток</strong> и распределение времени прохождения</span>
                    </li>
                    <li>
                        <span class="feature-check">✓</span>
                        <span><strong>Сегментация аудитории</strong> и детальный просмотр анкет участников</span>
                    </li>
                    <li>
                        <span class="feature-check">✓</span>
                        <span><strong>Экспорт отчетов</strong> в форматы Excel, CSV и PDF</span>
                    </li>
                </ul>

                <p class="pro-footnote">
                    💡 Конструктор опросов и опросы с ветвлением остаются бесплатными для всех пользователей.
                </p>

                @if(!$user->is_admin)
                    <div class="billing-actions">
                        <form method="POST" action="{{ route('billing.subscribe.yookassa') }}" class="w-100">
                            @csrf
                            <button type="submit" class="nav-link1 billing-cta-btn">
                                @if($hasPro)
                                    Продлить через ЮKassa (+30 дней) — {{ number_format($proPrice, 0, ',', ' ') }} ₽
                                @else
                                    Оплатить через ЮKassa — {{ number_format($proPrice, 0, ',', ' ') }} ₽
                                @endif
                            </button>
                        </form>

                        <div class="gateway-hint">
                            @if($isYooKassaLive)
                                <span>🔒 Подключена ЮKassa (магазин {{ config('services.yookassa.shop_id') }})</span>
                            @else
                                <span>🧪 Демо-режим кассы (добавьте <code>YOOKASSA_SECRET_KEY</code> в .env для live-тестирования)</span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('billing.subscribe.balance') }}" class="w-100" style="margin-top: 10px;">
                            @csrf
                            @if($user->balance >= $proPrice)
                                <button type="submit" class="nav-link2 billing-balance-btn">
                                    Оплатить с баланса ({{ number_format($proPrice, 0, ',', ' ') }} ₽)
                                </button>
                            @else
                                <button type="button" class="nav-link2 billing-balance-btn disabled" disabled title="Не хватает средств на балансе">
                                    Оплатить с баланса ({{ number_format($proPrice, 0, ',', ' ') }} ₽)
                                </button>
                                <span class="balance-shortage-hint">
                                    Не хватает {{ number_format($proPrice - (float) $user->balance, 2, ',', ' ') }} ₽ на балансе
                                </span>
                            @endif
                        </form>
                    </div>
                @else
                    <div class="admin-notice-box">
                        Вам доступны все преимущества SurveyHub Pro с правами администратора.
                    </div>
                @endif
            </div>

            {{-- Карточка 2: Партнерский баланс и вывод --}}
            <div class="billing-card glass-card">
                <div class="billing-card-header">
                    <div>
                        <span class="badge badge-purple">Партнерская программа</span>
                        <h2>Баланс автора</h2>
                    </div>
                    <div class="reward-rate-badge">
                        {{ number_format($rewardPerMilestone, 0, ',', ' ') }} ₽ за {{ $milestoneStep }} прохождений
                    </div>
                </div>

                <div class="balance-metrics-row">
                    <div class="balance-metric-card primary">
                        <span class="metric-caption">Доступно к выводу</span>
                        <div class="metric-number">
                            {{ number_format($user->balance, 2, ',', ' ') }} <span class="currency">₽</span>
                        </div>
                        <span class="metric-subtext">Всего заработано: {{ number_format($monetizationSummary['total_credited_amount'], 2, ',', ' ') }} ₽</span>
                    </div>

                    <div class="balance-metric-card pending-bait-box">
                        <span class="metric-caption">Накоплено в процессе</span>
                        <div class="metric-number text-accent">
                            {{ number_format($monetizationSummary['total_pending_amount'], 2, ',', ' ') }} <span class="currency">₽</span>
                        </div>
                        <span class="metric-subtext">По факту (0,50 ₽ / ответ) • зачисляется при достижении 100 прохождений</span>
                    </div>
                </div>

                <div class="payout-rules-note">
                    ℹ️ Учитываются публичные незаблокированные опросы, только авторизованные участники и прохождения от 5 секунд.
                </div>

                <div class="payout-form-wrapper">
                    <h3>Заявка на вывод средств</h3>
                    @if($user->balance >= $minPayout)
                        <form method="POST" action="{{ route('billing.payout.store') }}" class="payout-form">
                            @csrf
                            <div class="payout-form-grid">
                                <div class="payout-field">
                                    <label for="payout_amount">Сумма (мин. {{ number_format($minPayout, 0) }} ₽):</label>
                                    <input type="number"
                                           id="payout_amount"
                                           name="amount"
                                           step="0.01"
                                           min="{{ $minPayout }}"
                                           max="{{ (float) $user->balance }}"
                                           value="{{ old('amount', (float) $user->balance) }}"
                                           required
                                           class="admin-input">
                                </div>
                                <div class="payout-field">
                                    <label for="payout_method">Способ перевода:</label>
                                    <select id="payout_method" name="method" required class="admin-input">
                                        <option value="sbp" {{ old('method') === 'sbp' ? 'selected' : '' }}>СБП (по номеру телефона)</option>
                                        <option value="card" {{ old('method') === 'card' ? 'selected' : '' }}>Банковская карта (РФ)</option>
                                        <option value="yoomoney" {{ old('method') === 'yoomoney' ? 'selected' : '' }}>ЮMoney (кошелек)</option>
                                    </select>
                                </div>
                                <div class="payout-field payout-field-full">
                                    <label for="payout_requisites">Реквизиты получателя:</label>
                                    <input type="text"
                                           id="payout_requisites"
                                           name="requisites"
                                           value="{{ old('requisites') }}"
                                           placeholder="+7 (999) 000-00-00 (банк) / Номер карты / Номер кошелька"
                                           required
                                           class="admin-input">
                                </div>
                            </div>
                            <button type="submit" class="nav-link1 payout-submit-btn">
                                Запросить вывод средств
                            </button>
                        </form>
                    @else
                        <div class="payout-threshold-hint">
                            <span class="threshold-icon">💡</span>
                            <div>
                                <strong>Минимальная сумма для вывода — {{ number_format($minPayout, 0) }} ₽.</strong>
                                <p>Накопите минимум {{ number_format($minPayout, 0) }} ₽ на доступном балансе за счет прохождений ваших публичных опросов, чтобы оформить заявку на вывод.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Секция: Монетизация моих опросов --}}
        <div class="monetization-section glass-card">
            <div class="section-title-row">
                <div>
                    <h2>Монетизация моих опросов</h2>
                    <p class="section-description">
                        Прогресс достижения каждых 100 верифицированных прохождений и накопленные средства
                    </p>
                </div>
                <div class="section-meta-count">
                    Верифицированных прохождений: <strong>{{ $monetizationSummary['total_verified_completions'] }}</strong>
                </div>
            </div>

            @if(!empty($monetizationSummary['surveys_breakdown']))
                <div class="monetization-surveys-list">
                    @foreach($monetizationSummary['surveys_breakdown'] as $item)
                        <div class="monetization-survey-card">
                            <div class="survey-card-header">
                                <a href="{{ route('surveys.results', $item['survey']) }}" class="survey-title-link">
                                    {{ $item['survey']->title }}
                                </a>
                                <div class="survey-badges">
                                    @if($item['stats']['credited_amount'] > 0)
                                        <span class="badge badge-success">
                                            Получено наград: {{ number_format($item['stats']['credited_amount'], 2, ',', ' ') }} ₽
                                        </span>
                                    @endif
                                    <span class="badge badge-purple">
                                        Всего: {{ $item['stats']['verified_count'] }} прохождений
                                    </span>
                                </div>
                            </div>

                            <div class="survey-progress-info">
                                <div class="progress-info-left">
                                    <strong>{{ $item['stats']['current_step_count'] }} / 100</strong> верифицированных прохождений
                                </div>
                                <div class="progress-info-right">
                                    Накоплено: <strong>{{ number_format($item['stats']['pending_amount'], 2, ',', ' ') }} ₽</strong>
                                    <span class="remaining-text">(осталось {{ $item['stats']['remaining_to_next'] }} до +50 ₽)</span>
                                </div>
                            </div>

                            <div class="monetization-progress-track">
                                <div class="monetization-progress-fill" style="width: {{ $item['stats']['progress_percent'] }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state-box">
                    <p>У вас пока нет активных публичных опросов для монетизации.</p>
                    <a href="{{ route('surveys.create') }}" class="nav-link1" style="display: inline-block; margin-top: 10px;">
                        Создать публичный опрос →
                    </a>
                </div>
            @endif
        </div>

        {{-- Секция: История оплат подписки Pro --}}
        <div class="glass-card" style="margin-bottom: 24px;">
            <div class="section-title-row" style="margin-bottom: 12px;">
                <div>
                    <h2>История оплат подписки Pro</h2>
                    <p class="section-description">
                        Статусы платежей подписки SurveyHub Pro с возможностью продолжения или отмены незавершенных оплат
                    </p>
                </div>
            </div>

            <div class="admin-table-wrapper" style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Дата</th>
                            <th>Способ</th>
                            <th>Сумма</th>
                            <th>Статус</th>
                            <th style="text-align: right;">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $pm)
                            <tr>
                                <td>#{{ $pm->id }}</td>
                                <td style="font-size: 0.82rem; color: var(--text-secondary);">
                                    {{ $pm->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td>
                                    @if($pm->provider === 'yookassa')
                                        <span class="badge badge-purple" style="font-size: 0.78rem;">ЮKassa</span>
                                    @elseif($pm->provider === 'balance')
                                        <span class="badge badge-success" style="font-size: 0.78rem;">С баланса</span>
                                    @else
                                        <span class="badge badge-muted" style="font-size: 0.78rem;">Демо</span>
                                    @endif
                                </td>
                                <td style="font-weight: 700; color: #966EBD;">
                                    {{ number_format($pm->amount, 2, ',', ' ') }} ₽
                                </td>
                                <td>
                                    @if($pm->status === 'succeeded')
                                        <span class="badge badge-success">Оплачен</span>
                                    @elseif($pm->status === 'pending')
                                        <span class="badge badge-gold">Не завершен</span>
                                    @elseif($pm->status === 'canceled')
                                        <span class="badge badge-muted">Отменен</span>
                                    @else
                                        <span class="badge">{{ $pm->status }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    @if($pm->status === 'pending')
                                        <div style="display: inline-flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                            @if($pm->confirmation_url)
                                                <a href="{{ $pm->confirmation_url }}" class="nav-link1" style="font-size: 0.78rem; padding: 4px 10px;">
                                                    Продолжить оплату
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('billing.payment.cancel', $pm) }}" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn-danger-glass" style="font-size: 0.78rem; padding: 4px 10px;">
                                                    Отменить
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span style="font-size: 0.8rem; color: var(--text-muted);">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="no-answers" style="text-align: center; padding: 18px;">
                                    История оплат пока пуста
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Секция: История заявок на вывод и журнал операций --}}
        <div class="billing-history-grid">

            {{-- Таблица заявок на вывод --}}
            <div class="history-card glass-card">
                <h3>Заявки на вывод средств</h3>
                <div class="admin-table-wrapper" style="margin-top: 12px; overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Сумма</th>
                                <th>Способ</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payoutRequests as $req)
                                <tr>
                                    <td>{{ $req->created_at->format('d.m.Y H:i') }}</td>
                                    <td style="font-weight: 700; color: #966EBD;">
                                        {{ number_format($req->amount, 2, ',', ' ') }} ₽
                                    </td>
                                    <td>
                                        <span style="font-size: 0.85rem;">{{ strtoupper($req->method) }}</span>
                                        <div style="font-size: 0.78rem; color: var(--text-muted);">{{ Str::limit($req->requisites, 18) }}</div>
                                    </td>
                                    <td>
                                        @if($req->status === 'approved')
                                            <span class="badge badge-success">Одобрена</span>
                                        @elseif($req->status === 'rejected')
                                            <span class="badge badge-danger">Отклонена</span>
                                            @if($req->admin_comment)
                                                <div style="font-size: 0.75rem; color: #f5222d; margin-top: 2px;">{{ $req->admin_comment }}</div>
                                            @endif
                                        @else
                                            <span class="badge badge-gold">На проверке</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="no-answers" style="text-align: center; padding: 18px;">
                                        Заявок на вывод пока не было
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Журнал операций баланса и подписок --}}
            <div class="history-card glass-card">
                <h3>Операции по балансу</h3>
                <div class="admin-table-wrapper" style="margin-top: 12px; overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Операция</th>
                                <th style="text-align: right;">Сумма</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($balanceTransactions as $tx)
                                <tr>
                                    <td style="font-size: 0.82rem; color: var(--text-secondary);">
                                        {{ $tx->created_at->format('d.m.Y H:i') }}
                                    </td>
                                    <td>
                                        <div style="font-size: 0.88rem; font-weight: 500;">
                                            {{ $tx->description }}
                                        </div>
                                    </td>
                                    <td style="text-align: right; font-weight: 700; white-space: nowrap; color: {{ $tx->amount > 0 ? '#52c41a' : '#f5222d' }};">
                                        {{ $tx->amount > 0 ? '+' : '' }}{{ number_format($tx->amount, 2, ',', ' ') }} ₽
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="no-answers" style="text-align: center; padding: 18px;">
                                        Операций пока не зарегистрировано
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </div>
</x-app-layout>
