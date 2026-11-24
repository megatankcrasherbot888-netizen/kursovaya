<?php

namespace App\Services;

use App\Models\BalanceTransaction;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MonetizationService
{
    public const PRO_PRICE_RUB = 299.00;
    public const PRO_DURATION_DAYS = 30;
    public const REWARD_PER_MILESTONE = 50.00; // 50 ₽ за 100 прохождений
    public const MILESTONE_STEP = 100;
    public const RATE_PER_COMPLETION = 0.50; // для отображения накопленной «байт»-суммы
    public const MIN_DURATION_SECONDS = 5; // антифрод: не засчитывать прокликивание быстрее 5 сек
    public const MIN_PAYOUT_RUB = 50.00;

    public function getVerifiedCompletionsCount(Survey $survey): int
    {
        if ($survey->access_type !== 'public' || $survey->is_blocked) {
            return 0;
        }

        return (int) $survey->entries()
            ->whereNotNull('user_id')
            ->where('duration', '>=', self::MIN_DURATION_SECONDS)
            ->count();
    }

    public function getSurveyMonetizationStats(Survey $survey): array
    {
        $verifiedCount = $this->getVerifiedCompletionsCount($survey);
        $paidMilestones = (int) $survey->paid_milestones;
        $creditedAmount = (float) ($paidMilestones * self::REWARD_PER_MILESTONE);
        $currentStepCount = max(0, $verifiedCount - $paidMilestones * self::MILESTONE_STEP);
        $remainingToNext = max(0, self::MILESTONE_STEP - $currentStepCount);
        $pendingAmount = (float) round($currentStepCount * self::RATE_PER_COMPLETION, 2);
        $progressPercent = min(100, $currentStepCount);

        return [
            'verified_count' => $verifiedCount,
            'paid_milestones' => $paidMilestones,
            'credited_amount' => $creditedAmount,
            'current_step_count' => $currentStepCount,
            'remaining_to_next' => $remainingToNext,
            'pending_amount' => $pendingAmount,
            'progress_percent' => $progressPercent,
        ];
    }

    public function getUserMonetizationSummary(User $user): array
    {
        $surveys = $user->surveys()
            ->where('access_type', 'public')
            ->where('is_blocked', false)
            ->get();

        $totalPendingAmount = 0.0;
        $totalVerifiedCompletions = 0;
        $surveysBreakdown = [];

        foreach ($surveys as $survey) {
            $stats = $this->getSurveyMonetizationStats($survey);
            $surveysBreakdown[] = [
                'survey' => $survey,
                'stats' => $stats,
            ];

            $totalPendingAmount += $stats['pending_amount'];
            $totalVerifiedCompletions += $stats['verified_count'];
        }

        $totalCreditedAmount = (float) BalanceTransaction::where('user_id', $user->id)
            ->where('type', 'milestone_reward')
            ->sum('amount');

        return [
            'balance' => (float) $user->balance,
            'total_pending_amount' => (float) round($totalPendingAmount, 2),
            'total_credited_amount' => (float) round($totalCreditedAmount, 2),
            'total_verified_completions' => (int) $totalVerifiedCompletions,
            'surveys_breakdown' => $surveysBreakdown,
        ];
    }

    public function checkAndRewardSurvey(Survey $survey): int
    {
        return DB::transaction(function () use ($survey) {
            $survey = Survey::with('user')->lockForUpdate()->find($survey->id);

            if (!$survey || $survey->access_type !== 'public' || $survey->is_blocked || !$survey->user) {
                return 0;
            }

            $verified = $this->getVerifiedCompletionsCount($survey);
            $reached = intdiv($verified, self::MILESTONE_STEP);
            $newMilestones = $reached - (int) $survey->paid_milestones;

            if ($newMilestones <= 0) {
                return 0;
            }

            $reward = $newMilestones * self::REWARD_PER_MILESTONE;

            $survey->paid_milestones = $reached;
            $survey->save();

            $survey->user->increment('balance', $reward);

            BalanceTransaction::create([
                'user_id' => $survey->user->id,
                'survey_id' => $survey->id,
                'type' => 'milestone_reward',
                'amount' => $reward,
                'description' => "Награда за " . ($reached * self::MILESTONE_STEP) . " верифицированных прохождений опроса «{$survey->title}»",
            ]);

            return $newMilestones;
        });
    }

    public function activateProForPayment(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $payment = Payment::with('user')->lockForUpdate()->find($payment->id);

            if (!$payment || $payment->status === 'succeeded') {
                return false;
            }

            $payment->update([
                'status' => 'succeeded',
                'paid_at' => now(),
            ]);

            if ($payment->user) {
                $this->extendUserPro($payment->user, (int) $payment->plan_days);
            }

            return true;
        });
    }

    public function extendUserPro(User $user, int $days = self::PRO_DURATION_DAYS): void
    {
        $baseTime = ($user->pro_expires_at !== null && $user->pro_expires_at->isFuture())
            ? $user->pro_expires_at->copy()
            : now();

        $user->pro_expires_at = $baseTime->addDays($days);
        $user->save();
    }

    public function purchaseProFromBalance(User $user): Payment
    {
        return DB::transaction(function () use ($user) {
            $user = User::lockForUpdate()->find($user->id);

            if ((float) $user->balance < self::PRO_PRICE_RUB) {
                throw new \RuntimeException('Недостаточно средств на балансе.');
            }

            $user->decrement('balance', self::PRO_PRICE_RUB);

            BalanceTransaction::create([
                'user_id' => $user->id,
                'survey_id' => null,
                'type' => 'pro_purchase',
                'amount' => -self::PRO_PRICE_RUB,
                'description' => 'Оплата подписки SurveyHub Pro с баланса',
            ]);

            $payment = Payment::create([
                'user_id' => $user->id,
                'provider' => 'balance',
                'amount' => self::PRO_PRICE_RUB,
                'status' => 'succeeded',
                'plan_days' => self::PRO_DURATION_DAYS,
                'paid_at' => now(),
            ]);

            $this->extendUserPro($user, self::PRO_DURATION_DAYS);

            return $payment;
        });
    }

    public function createPayoutRequest(User $user, float $amount, string $method, string $requisites): PayoutRequest
    {
        $amount = round($amount, 2);

        return DB::transaction(function () use ($user, $amount, $method, $requisites) {
            $user = User::lockForUpdate()->find($user->id);

            if ($amount < self::MIN_PAYOUT_RUB || $amount > (float) $user->balance) {
                throw new \RuntimeException('Недопустимая сумма для вывода.');
            }

            $user->decrement('balance', $amount);

            BalanceTransaction::create([
                'user_id' => $user->id,
                'survey_id' => null,
                'type' => 'payout_reserve',
                'amount' => -$amount,
                'description' => "Запрос вывода средств ({$method})",
            ]);

            return PayoutRequest::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'method' => $method,
                'requisites' => $requisites,
                'status' => 'pending',
            ]);
        });
    }

    public function approvePayout(PayoutRequest $payout, ?string $comment = null): void
    {
        DB::transaction(function () use ($payout, $comment) {
            $payout = PayoutRequest::lockForUpdate()->find($payout->id);

            if (!$payout || $payout->status !== 'pending') {
                throw new \RuntimeException('Заявка уже обработана.');
            }

            $payout->update([
                'status' => 'approved',
                'processed_at' => now(),
                'admin_comment' => $comment,
            ]);
        });
    }

    public function rejectPayout(PayoutRequest $payout, ?string $comment = null): void
    {
        DB::transaction(function () use ($payout, $comment) {
            $payout = PayoutRequest::with('user')->lockForUpdate()->find($payout->id);

            if (!$payout || $payout->status !== 'pending') {
                throw new \RuntimeException('Заявка уже обработана.');
            }

            $payout->update([
                'status' => 'rejected',
                'processed_at' => now(),
                'admin_comment' => $comment,
            ]);

            if ($payout->user) {
                $payout->user->increment('balance', (float) $payout->amount);
            }

            BalanceTransaction::create([
                'user_id' => $payout->user_id,
                'survey_id' => null,
                'type' => 'payout_refund',
                'amount' => (float) $payout->amount,
                'description' => 'Возврат средств по отклоненной заявке на вывод',
            ]);
        });
    }
}
