<x-app-layout>
    <div class="mock-checkout-wrapper">
        <div class="mock-checkout-card glass-card">
            <div class="mock-checkout-head">
                <span class="badge badge-purple">Тестовая касса ЮKassa (Demo)</span>
                <h1>Оплата SurveyHub Pro (30 дней)</h1>
                <p class="text-secondary">
                    Номер заказа: <strong class="tabular-nums">#{{ $payment->id }}</strong>
                </p>
            </div>

            <div class="mock-checkout-amount-box">
                <span class="text-secondary" style="font-size: 0.8125rem; display: block;">Сумма к оплате:</span>
                <div class="amount-value">
                    {{ number_format($payment->amount, 2, ',', ' ') }} ₽
                </div>
                <span class="text-success" style="font-size: 0.8rem; font-weight: 600;">Тестовый платеж (без списания средств)</span>
            </div>

            <div class="mock-checkout-notice">
                <svg class="ui-icon" style="color: var(--brand-yellow-text); margin-top: 2px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6"/><path d="M10 9V3"/><path d="M14 9V3"/><path d="M6.86 14.37 10 9h4l3.14 5.37a2 2 0 0 1-1.72 3.01H8.58a2 2 0 0 1-1.72-3.01Z"/><path d="M7 17.5h10"/></svg>
                <p>
                    Данная страница эмулирует шлюз ЮKassa в среде разработки. Для переключения на настоящую тестовую песочницу ЮKassa укажите выданный ключ <code>YOOKASSA_SECRET_KEY</code> в файле <code>.env</code>.
                </p>
            </div>

            <form method="POST" action="{{ route('billing.mock_confirm', $payment) }}" class="mock-checkout-actions">
                @csrf
                <button type="submit" name="action" value="approve" class="nav-link1 mock-approve-btn">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    <span>Подтвердить оплату (Успешно)</span>
                </button>

                <button type="submit" name="action" value="cancel" class="btn-danger-glass mock-cancel-btn">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    <span>Отменить платеж</span>
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
