<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge badge-purple">Администрирование</span>
                <h1>Финансы и подписки</h1>
            </div>

            <div class="admin-nav">
                <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                    Опросы
                </a>
                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    Пользователи
                </a>
                <a href="{{ route('admin.finance') }}" class="{{ request()->routeIs('admin.finance') ? 'active' : '' }}">
                    Финансы
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="status-message">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="error-alert">
                {{ session('error') }}
            </div>
        @endif

        {{-- Сводные KPI-карточки подписок --}}
        <div class="admin-finance-stats is-two-col">
            <div class="admin-kpi-card">
                <span class="kpi-label">Выручка от Про-подписок</span>
                <div class="kpi-value text-purple">
                    {{ number_format($kpi['total_revenue'] ?? 0, 2, ',', ' ') }} ₽
                </div>
                <span class="kpi-subtext">ЮKassa и внешние платежи</span>
            </div>

            <div class="admin-kpi-card">
                <span class="kpi-label">Активных Про-подписок</span>
                <div class="kpi-value text-accent">
                    {{ $kpi['active_pro'] ?? 0 }}
                </div>
                <span class="kpi-subtext">Пользователи с активным Про</span>
            </div>

            {{-- [PARTNER_MONETIZATION_PAUSED]
            <div class="admin-kpi-card">
                <span class="kpi-label">Заявок на вывод в ожидании</span>
                <div class="kpi-value {{ ($kpi['pending_payouts'] ?? 0) > 0 ? 'text-warning' : '' }}">
                    {{ $kpi['pending_payouts'] ?? 0 }}
                </div>
                <span class="kpi-subtext">Требуют обработки</span>
            </div>

            <div class="admin-kpi-card">
                <span class="kpi-label">Выплачено авторам</span>
                <div class="kpi-value text-success">
                    {{ number_format($kpi['paid_to_authors'] ?? 0, 2, ',', ' ') }} ₽
                </div>
                <span class="kpi-subtext">По одобренным заявкам</span>
            </div>
            --}}
        </div>

        {{-- [PARTNER_MONETIZATION_PAUSED] Таблица: Заявки авторов на вывод средств
        <div class="glass-card">
            <div class="section-title-row">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h2 style="margin: 0;">Заявки на вывод средств</h2>
                    @if($pendingPayouts->isNotEmpty())
                        <span class="badge badge-warning tabular-nums">Ожидают: {{ $pendingPayouts->count() }}</span>
                    @endif
                </div>
            </div>

            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Автор</th>
                            <th>Сумма</th>
                            <th>Способ и реквизиты</th>
                            <th>Дата</th>
                            <th>Статус</th>
                            <th style="text-align: right; min-width: 320px;">Действия / Комментарий</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingPayouts as $payout)
                            <tr class="payout-row-pending">
                                <td style="font-weight: 600;">#{{ $payout->id }}</td>
                                <td>
                                    <a href="{{ route('user.profile', $payout->user) }}" class="author-link">
                                        {{ $payout->user->name }}
                                    </a>
                                    <div class="text-secondary" style="font-size: 0.78rem;">{{ $payout->user->email }}</div>
                                </td>
                                <td class="text-brand" style="font-weight: 600; white-space: nowrap;">
                                    {{ number_format($payout->amount, 2, ',', ' ') }} ₽
                                </td>
                                <td>
                                    <span class="badge badge-purple">{{ strtoupper($payout->method) }}</span>
                                    <div style="font-size: 0.8125rem; margin-top: 4px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $payout->requisites }}</div>
                                </td>
                                <td class="text-secondary" style="white-space: nowrap;">
                                    {{ $payout->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td>
                                    <span class="badge badge-gold">На проверке</span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="payout-actions-inline">
                                        <input type="text"
                                               name="admin_comment"
                                               placeholder="Комментарий..."
                                               form="approve-form-{{ $payout->id }}"
                                               class="admin-input payout-comment-input"
                                               oninput="document.getElementById('reject-comment-{{ $payout->id }}').value = this.value">

                                        <form id="approve-form-{{ $payout->id }}" method="POST" action="{{ route('admin.payout.approve', $payout) }}">
                                            @csrf
                                            <button type="submit" class="nav-link1 btn-sm">
                                                <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                                <span>Одобрить</span>
                                            </button>
                                        </form>

                                        <form id="reject-form-{{ $payout->id }}" method="POST" action="{{ route('admin.payout.reject', $payout) }}">
                                            @csrf
                                            <input type="hidden" id="reject-comment-{{ $payout->id }}" name="admin_comment" value="">
                                            <button type="submit" class="btn-danger-glass btn-sm">
                                                <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                <span>Отклонить</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            @if($processedPayouts->isEmpty())
                                <tr>
                                    <td colspan="7" class="no-answers" style="text-align: center; padding: 24px;">
                                        Заявок на вывод пока не поступало
                                    </td>
                                </tr>
                            @endif
                        @endforelse

                        @foreach($processedPayouts as $payout)
                            <tr>
                                <td class="text-secondary">#{{ $payout->id }}</td>
                                <td>
                                    <a href="{{ route('user.profile', $payout->user) }}" class="author-link">
                                        {{ $payout->user->name }}
                                    </a>
                                </td>
                                <td style="white-space: nowrap;">{{ number_format($payout->amount, 2, ',', ' ') }} ₽</td>
                                <td>
                                    <span style="font-weight: 500;">{{ strtoupper($payout->method) }}</span>
                                    <span class="text-muted" style="font-size: 0.78rem; margin-left: 6px;">{{ Str::limit($payout->requisites, 16) }}</span>
                                </td>
                                <td class="text-secondary" style="white-space: nowrap;">
                                    {{ $payout->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td>
                                    @if($payout->status === 'approved')
                                        <span class="badge-success">Одобрена</span>
                                    @else
                                        <span class="badge-danger">Отклонена</span>
                                    @endif
                                </td>
                                <td style="text-align: right;" class="text-secondary">
                                    @if($payout->admin_comment)
                                        <span title="{{ $payout->admin_comment }}">{{ Str::limit($payout->admin_comment, 30) }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $payout->processed_at?->format('d.m.Y H:i') }}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        --}}

        {{-- Таблица: История оплат подписки Pro --}}
        <div class="glass-card">
            <div class="section-title-row">
                <h2>История оплат подписки Бланк Про</h2>
            </div>

            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Пользователь</th>
                            <th>Способ оплаты</th>
                            <th>Сумма</th>
                            <th>Статус</th>
                            <th>Дата платежа</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $pm)
                            <tr>
                                <td>#{{ $pm->id }}</td>
                                <td>
                                    @if($pm->user)
                                        <a href="{{ route('user.profile', $pm->user) }}" class="author-link">
                                            {{ $pm->user->name }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.78rem;">{{ $pm->user->email }}</div>
                                    @else
                                        <span class="text-muted">Удаленный пользователь</span>
                                    @endif
                                </td>
                                <td>
                                    @if($pm->provider === 'yookassa')
                                        <span class="badge badge-purple">ЮKassa</span>
                                    @elseif($pm->provider === 'balance')
                                        <span class="badge badge-gold">С баланса</span>
                                    @else
                                        <span class="badge badge-muted">Демо-режим</span>
                                    @endif
                                </td>
                                <td class="text-brand" style="font-weight: 600;">
                                    {{ number_format($pm->amount, 2, ',', ' ') }} ₽
                                </td>
                                <td>
                                    @if($pm->status === 'succeeded')
                                        <span class="badge-success">Оплачен</span>
                                    @elseif($pm->status === 'canceled')
                                        <span class="badge-danger">Отменен</span>
                                    @else
                                        <span class="badge badge-gold">В обработке</span>
                                    @endif
                                </td>
                                <td class="text-secondary" style="white-space: nowrap;">
                                    {{ $pm->paid_at ? $pm->paid_at->format('d.m.Y H:i') : $pm->created_at->format('d.m.Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="no-answers" style="text-align: center; padding: 24px;">
                                    Платежей подписки пока не зарегистрировано
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
