<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge badge-purple" style="margin-bottom: 6px;">Администрирование</span>
                <h1>Финансы и выплаты</h1>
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
            <div class="error-message">
                {{ session('error') }}
            </div>
        @endif

        {{-- 4 сводные KPI-карточки --}}
        <div class="admin-finance-stats">
            <div class="admin-kpi-card glass-card">
                <span class="kpi-label">Выручка от Pro-подписок</span>
                <div class="kpi-value text-purple">
                    {{ number_format($kpi['total_revenue'] ?? 0, 2, ',', ' ') }} ₽
                </div>
                <span class="kpi-subtext">ЮKassa и внешние платежи</span>
            </div>

            <div class="admin-kpi-card glass-card">
                <span class="kpi-label">Активных Pro-подписок</span>
                <div class="kpi-value text-accent">
                    {{ $kpi['active_pro'] ?? 0 }}
                </div>
                <span class="kpi-subtext">Пользователи с активным Pro</span>
            </div>

            <div class="admin-kpi-card glass-card">
                <span class="kpi-label">Заявок на вывод в ожидании</span>
                <div class="kpi-value {{ ($kpi['pending_payouts'] ?? 0) > 0 ? 'text-warning' : '' }}">
                    {{ $kpi['pending_payouts'] ?? 0 }}
                </div>
                <span class="kpi-subtext">Требуют обработки</span>
            </div>

            <div class="admin-kpi-card glass-card">
                <span class="kpi-label">Выплачено авторам</span>
                <div class="kpi-value text-success">
                    {{ number_format($kpi['paid_to_authors'] ?? 0, 2, ',', ' ') }} ₽
                </div>
                <span class="kpi-subtext">По одобренным заявкам</span>
            </div>
        </div>

        {{-- Таблица: Заявки авторов на вывод средств --}}
        <div class="admin-section glass-card" style="margin-top: 24px; padding: 22px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <h2 style="margin: 0; font-size: 1.3rem;">
                    Заявки на вывод средств
                    @if($pendingPayouts->isNotEmpty())
                        <span class="badge badge-warning" style="margin-left: 8px;">Ожидают: {{ $pendingPayouts->count() }}</span>
                    @endif
                </h2>
            </div>

            <div class="admin-table-wrapper" style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Автор</th>
                            <th>Сумма</th>
                            <th>Способ и реквизиты</th>
                            <th>Дата</th>
                            <th>Статус</th>
                            <th style="text-align: right; min-width: 280px;">Действия / Комментарий</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingPayouts as $payout)
                            <tr style="background: rgba(255, 194, 109, 0.04);">
                                <td style="font-weight: 700;">#{{ $payout->id }}</td>
                                <td>
                                    <a href="{{ route('user.profile', $payout->user) }}" class="user-link" style="font-weight: 600;">
                                        {{ $payout->user->name }}
                                    </a>
                                    <div style="font-size: 0.8rem; color: var(--text-secondary);">{{ $payout->user->email }}</div>
                                </td>
                                <td>
                                    <strong style="font-size: 1.05rem; color: #966EBD;">
                                        {{ number_format($payout->amount, 2, ',', ' ') }} ₽
                                    </strong>
                                </td>
                                <td>
                                    <span class="badge badge-purple">{{ strtoupper($payout->method) }}</span>
                                    <div style="font-size: 0.85rem; margin-top: 4px; font-family: monospace;">{{ $payout->requisites }}</div>
                                </td>
                                <td style="font-size: 0.85rem; color: var(--text-secondary);">
                                    {{ $payout->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td>
                                    <span class="badge badge-gold">На проверке</span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; flex-direction: column; gap: 6px; align-items: flex-end;">
                                        <div style="display: flex; gap: 8px; align-items: center; width: 100%; justify-content: flex-end;">
                                            <input type="text"
                                                   name="admin_comment"
                                                   placeholder="Комментарий..."
                                                   form="approve-form-{{ $payout->id }}"
                                                   class="admin-input payout-comment-input"
                                                   oninput="document.getElementById('reject-comment-{{ $payout->id }}').value = this.value">

                                            <form id="approve-form-{{ $payout->id }}" method="POST" action="{{ route('admin.payout.approve', $payout) }}" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="nav-link1" style="padding: 6px 14px; font-size: 0.82rem; white-space: nowrap;">
                                                    ✓ Одобрить
                                                </button>
                                            </form>

                                            <form id="reject-form-{{ $payout->id }}" method="POST" action="{{ route('admin.payout.reject', $payout) }}" style="display: inline;">
                                                @csrf
                                                <input type="hidden" id="reject-comment-{{ $payout->id }}" name="admin_comment" value="">
                                                <button type="submit" class="btn-danger-glass" style="padding: 6px 14px; font-size: 0.82rem; white-space: nowrap;">
                                                    ✕ Отклонить
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            @if($processedPayouts->isEmpty())
                                <tr>
                                    <td colspan="7" class="no-answers" style="text-align: center; padding: 20px;">
                                        Заявок на вывод пока не поступало
                                    </td>
                                </tr>
                            @endif
                        @endforelse

                        {{-- Обработанные заявки --}}
                        @foreach($processedPayouts as $payout)
                            <tr style="opacity: 0.85;">
                                <td>#{{ $payout->id }}</td>
                                <td>
                                    <a href="{{ route('user.profile', $payout->user) }}" class="user-link">
                                        {{ $payout->user->name }}
                                    </a>
                                </td>
                                <td>{{ number_format($payout->amount, 2, ',', ' ') }} ₽</td>
                                <td>
                                    <span style="font-size: 0.82rem;">{{ strtoupper($payout->method) }}</span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted); margin-left: 6px;">{{ Str::limit($payout->requisites, 16) }}</span>
                                </td>
                                <td style="font-size: 0.82rem; color: var(--text-secondary);">
                                    {{ $payout->created_at->format('d.m.Y H:i') }}
                                </td>
                                <td>
                                    @if($payout->status === 'approved')
                                        <span class="badge badge-success">Одобрена</span>
                                    @else
                                        <span class="badge badge-danger">Отклонена</span>
                                    @endif
                                </td>
                                <td style="text-align: right; font-size: 0.82rem; color: var(--text-secondary);">
                                    @if($payout->admin_comment)
                                        <span title="{{ $payout->admin_comment }}">{{ Str::limit($payout->admin_comment, 30) }}</span>
                                    @else
                                        <span>—</span>
                                    @endif
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $payout->processed_at?->format('d.m.Y H:i') }}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Таблица: История оплат подписки Pro --}}
        <div class="admin-section glass-card" style="margin-top: 24px; padding: 22px;">
            <h2 style="margin: 0 0 16px; font-size: 1.3rem;">История оплат подписки SurveyHub Pro</h2>
            <div class="admin-table-wrapper" style="overflow-x: auto;">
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
                                        <a href="{{ route('user.profile', $pm->user) }}" class="user-link" style="font-weight: 500;">
                                            {{ $pm->user->name }}
                                        </a>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);">{{ $pm->user->email }}</div>
                                    @else
                                        <span style="color: var(--text-muted);">Удаленный пользователь</span>
                                    @endif
                                </td>
                                <td>
                                    @if($pm->provider === 'yookassa')
                                        <span class="badge badge-purple">ЮKassa</span>
                                    @elseif($pm->provider === 'balance')
                                        <span class="badge badge-gold">С баланса</span>
                                    @else
                                        <span class="badge badge-muted">Демо (Mock)</span>
                                    @endif
                                </td>
                                <td style="font-weight: 700; color: #966EBD;">
                                    {{ number_format($pm->amount, 2, ',', ' ') }} ₽
                                </td>
                                <td>
                                    @if($pm->status === 'succeeded')
                                        <span class="badge badge-success">Оплачен</span>
                                    @elseif($pm->status === 'canceled')
                                        <span class="badge badge-danger">Отменен</span>
                                    @else
                                        <span class="badge badge-gold">В обработке</span>
                                    @endif
                                </td>
                                <td style="font-size: 0.85rem; color: var(--text-secondary);">
                                    {{ $pm->paid_at ? $pm->paid_at->format('d.m.Y H:i') : $pm->created_at->format('d.m.Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="no-answers" style="text-align: center; padding: 20px;">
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
