<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MonetizationService;
use App\Services\YooKassaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(MonetizationService $monetization, YooKassaService $yooKassa): View
    {
        $user = Auth::user();

        $user->payments()
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subHour())
            ->update(['status' => 'canceled']);

        $hasPro = $user->hasPro();
        $summary = $monetization->getUserMonetizationSummary($user);
        $monetizationSummary = $summary;
        $payments = $user->payments()->latest()->take(10)->get();
        $payoutRequests = $user->payoutRequests()->latest()->take(10)->get();
        $balanceTransactions = $user->balanceTransactions()->latest()->take(20)->get();
        $isLive = $yooKassa->isLiveConfigured();
        $isYooKassaLive = $isLive;

        $proPrice = MonetizationService::PRO_PRICE_RUB;
        $proDurationDays = MonetizationService::PRO_DURATION_DAYS;
        $rewardPerMilestone = MonetizationService::REWARD_PER_MILESTONE;
        $milestoneStep = MonetizationService::MILESTONE_STEP;
        $minPayout = MonetizationService::MIN_PAYOUT_RUB;

        return view('billing.index', compact(
            'user',
            'hasPro',
            'summary',
            'monetizationSummary',
            'payments',
            'payoutRequests',
            'balanceTransactions',
            'isLive',
            'isYooKassaLive',
            'proPrice',
            'proDurationDays',
            'rewardPerMilestone',
            'milestoneStep',
            'minPayout'
        ));
    }

    public function subscribeYooKassa(YooKassaService $yooKassa): RedirectResponse
    {
        if (Auth::user()->is_admin) {
            return redirect()->route('billing.index')->with('warning', 'Администраторам подписка Pro доступна без ограничений.');
        }

        $user = Auth::user();
        $isLive = $yooKassa->isLiveConfigured();

        $payment = Payment::create([
            'user_id' => $user->id,
            'provider' => $isLive ? 'yookassa' : 'mock',
            'amount' => MonetizationService::PRO_PRICE_RUB,
            'status' => 'pending',
            'plan_days' => MonetizationService::PRO_DURATION_DAYS,
        ]);

        try {
            $paymentData = $yooKassa->createPayment(
                $payment,
                'Подписка SurveyHub Pro на ' . MonetizationService::PRO_DURATION_DAYS . ' дней',
                route('billing.return', $payment)
            );

            $payment->update([
                'external_id' => $paymentData['external_id'],
                'confirmation_url' => $paymentData['confirmation_url'],
            ]);

            return redirect()->away($paymentData['confirmation_url']);
        } catch (\Throwable $e) {
            $payment->update(['status' => 'canceled']);
            return redirect()->route('billing.index')
                ->with('error', 'Не удалось инициализировать платеж: ' . $e->getMessage());
        }
    }

    public function mockCheckout(Payment $payment): View|RedirectResponse
    {
        abort_unless($payment->user_id === Auth::id() && $payment->provider === 'mock', 403);

        if ($payment->status !== 'pending') {
            return redirect()->route('billing.index')->with('warning', 'Этот платеж уже завершен или отменен.');
        }

        return view('billing.mock_checkout', compact('payment'));
    }

    public function mockConfirm(Request $request, Payment $payment, MonetizationService $monetization): RedirectResponse
    {
        abort_unless($payment->user_id === Auth::id() && $payment->provider === 'mock', 403);

        if ($payment->status !== 'pending') {
            return redirect()->route('billing.index')->with('warning', 'Этот платеж уже завершен или отменен.');
        }

        if ($request->has('cancel') || $request->input('action') === 'cancel') {
            $payment->update(['status' => 'canceled']);
            return redirect()->route('billing.index')->with('warning', 'Оплата отменена.');
        }

        $monetization->activateProForPayment($payment);

        return redirect()->route('billing.index')->with('success', 'Подписка SurveyHub Pro успешно активирована (Тестовый режим)!');
    }

    public function returnFromYooKassa(Payment $payment, YooKassaService $yooKassa, MonetizationService $monetization): RedirectResponse
    {
        abort_unless($payment->user_id === Auth::id(), 403);

        if ($payment->status === 'succeeded') {
            return redirect()->route('billing.index')->with('success', 'Подписка SurveyHub Pro активирована!');
        }

        if ($payment->provider === 'yookassa' && $payment->external_id) {
            try {
                $status = $yooKassa->fetchPaymentStatus($payment->external_id);

                if ($status === 'succeeded') {
                    $monetization->activateProForPayment($payment);
                    return redirect()->route('billing.index')->with('success', 'Подписка SurveyHub Pro активирована!');
                }

                if ($status === 'canceled') {
                    $payment->update(['status' => 'canceled']);
                    return redirect()->route('billing.index')->with('warning', 'Оплата была отменена.');
                }

                return redirect()->route('billing.index')->with('warning', 'Оплата не была завершена. Вы можете продолжить оплату в таблице «История оплат Pro» ниже или отменить платеж.');
            } catch (\Throwable $e) {
                return redirect()->route('billing.index')->with('warning', 'Не удалось сразу подтвердить статус платежа. Обновите страницу через пару секунд или проверьте статус в таблице ниже.');
            }
        }

        return redirect()->route('billing.index');
    }

    public function cancelPayment(
        Payment $payment,
        YooKassaService $yooKassa,
        MonetizationService $monetization
    ): RedirectResponse {
        abort_unless($payment->user_id === Auth::id(), 403);

        if ($payment->status !== 'pending') {
            return redirect()->route('billing.index')->with('warning', 'Этот платеж уже нельзя отменить.');
        }

        if ($payment->provider === 'yookassa' && $payment->external_id && $yooKassa->isLiveConfigured()) {
            try {
                $status = $yooKassa->fetchPaymentStatus($payment->external_id);

                if ($status === 'succeeded') {
                    $monetization->activateProForPayment($payment);
                    return redirect()->route('billing.index')->with('success', 'Платеж уже прошел — подписка SurveyHub Pro активирована!');
                }
            } catch (\Throwable $e) {
                // Ignore API check errors on cancel
            }
        }

        $payment->update(['status' => 'canceled']);

        return redirect()->route('billing.index')->with('warning', 'Незавершенный платеж отменен.');
    }

    public function subscribeFromBalance(MonetizationService $monetization): RedirectResponse
    {
        if (Auth::user()->is_admin) {
            return redirect()->route('billing.index')->with('warning', 'Администраторам подписка Pro доступна без ограничений.');
        }

        try {
            $monetization->purchaseProFromBalance(Auth::user());
            return redirect()->route('billing.index')->with('success', 'Подписка SurveyHub Pro успешно приобретена с баланса!');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['balance' => $e->getMessage()]);
        }
    }

    public function requestPayout(Request $request, MonetizationService $monetization): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . MonetizationService::MIN_PAYOUT_RUB],
            'method' => ['required', Rule::in(['yoomoney', 'card', 'sbp'])],
            'requisites' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'amount.min' => 'Минимальная сумма для вывода составляет ' . MonetizationService::MIN_PAYOUT_RUB . ' ₽.',
            'method.in' => 'Выберите один из доступных способов вывода.',
            'requisites.required' => 'Укажите реквизиты для перевода.',
        ]);

        try {
            $monetization->createPayoutRequest(
                Auth::user(),
                (float) $validated['amount'],
                $validated['method'],
                $validated['requisites']
            );

            return redirect()->route('billing.index')->with('success', 'Заявка на вывод средств успешно создана.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }
    }
}
