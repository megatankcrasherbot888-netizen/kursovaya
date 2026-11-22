<x-app-layout>
    <div class="mock-checkout-wrapper" style="min-height: calc(100vh - 200px); display: flex; align-items: center; justify-content: center; padding: 20px;">
        <div class="mock-checkout-card glass-card">
            <div style="text-align: center; margin-bottom: 20px;">
                <span class="badge badge-purple" style="margin-bottom: 10px;">Тестовая касса ЮKassa (Demo)</span>
                <h1 style="font-size: 1.6rem; margin: 8px 0;">Оплата SurveyHub Pro (30 дней)</h1>
                <p style="font-size: 0.88rem; color: var(--text-secondary);">
                    Номер заказа: <strong>#{{ $payment->id }}</strong>
                </p>
            </div>

            <div class="mock-checkout-amount-box">
                <span style="font-size: 0.85rem; color: var(--text-secondary); display: block;">Сумма к оплате:</span>
                <div class="amount-value">
                    {{ number_format($payment->amount, 2, ',', ' ') }} ₽
                </div>
                <span style="font-size: 0.8rem; color: #52c41a; font-weight: 600;">Тестовый платеж (без списания средств)</span>
            </div>

            <div class="mock-checkout-notice">
                <p>
                    🧪 Данная страница эмулирует шлюз ЮKassa в среде разработки. Для переключения на настоящую тестовую песочницу ЮKassa укажите выданный ключ <code>YOOKASSA_SECRET_KEY</code> в файле <code>.env</code>.
                </p>
            </div>

            <form method="POST" action="{{ route('billing.mock_confirm', $payment) }}" class="mock-checkout-actions">
                @csrf
                <button type="submit" name="action" value="approve" class="nav-link1 mock-approve-btn">
                    ✓ Подтвердить оплату (Успешно)
                </button>

                <button type="submit" name="action" value="cancel" class="nav-link2 mock-cancel-btn">
                    ✕ Отменить платеж
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
