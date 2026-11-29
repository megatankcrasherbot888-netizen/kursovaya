<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Survey;
use App\Models\User;
use App\Services\MonetizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.surveys');
    }

    public function surveys(Request $request): View
    {
        $surveys = Survey::with('user')
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%' . $request->string('search')->trim() . '%'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.surveys', compact('surveys'));
    }

    public function users(Request $request): View
    {
        $users = User::query()
            ->withCount('surveys')
            ->where('is_admin', false)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search')->trim() . '%';
                $q->where(fn ($sub) =>
                    $sub->where('name', 'like', $term)->orWhere('email', 'like', $term)
                );
            })
            ->paginate(10)
            ->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function toggleBlockSurvey(Survey $survey): RedirectResponse
    {
        $survey->update(['is_blocked' => !$survey->is_blocked]);

        $message = $survey->is_blocked
            ? "Опрос «{$survey->title}» заблокирован."
            : "Опрос «{$survey->title}» разблокирован.";

        return back()->with('success', $message);
    }

    public function destroySurvey(Survey $survey): RedirectResponse
    {
        $title = $survey->title;
        $survey->delete();

        return back()->with('success', "Опрос «{$title}» полностью удален.");
    }

    public function toggleBanUser(User $user): RedirectResponse
    {
        if ($user->is_admin || $user->id === Auth::id()) {
            return back()->with('error', 'Нельзя заблокировать администратора.');
        }

        $user->update(['is_banned' => !$user->is_banned]);

        $message = $user->is_banned
            ? "{$user->name} заблокирован."
            : "{$user->name} разблокирован.";

        return back()->with('success', $message);
    }

    public function finance(): View
    {
        Payment::where('status', 'pending')
            ->where('created_at', '<', now()->subHour())
            ->update(['status' => 'canceled']);

        $pendingPayouts = PayoutRequest::with('user')->where('status', 'pending')->latest()->get();
        $processedPayouts = PayoutRequest::with('user')->whereIn('status', ['approved', 'rejected'])->latest()->take(20)->get();
        $payments = Payment::with('user')->latest()->take(20)->get();

        $kpi = [
            'total_revenue' => (float) Payment::where('status', 'succeeded')->where('provider', '!=', 'balance')->sum('amount'),
            'active_pro' => User::where('is_admin', false)->where('pro_expires_at', '>', now())->count(),
            'pending_payouts' => PayoutRequest::where('status', 'pending')->count(),
            'paid_to_authors' => (float) PayoutRequest::where('status', 'approved')->sum('amount'),
        ];

        return view('admin.finance', compact(
            'pendingPayouts',
            'processedPayouts',
            'payments',
            'kpi'
        ));
    }

    public function approvePayout(Request $request, PayoutRequest $payout, MonetizationService $monetization): RedirectResponse
    {
        try {
            $monetization->approvePayout($payout, $request->input('admin_comment'));
            return back()->with('success', "Заявка на вывод #{$payout->id} одобрена.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectPayout(Request $request, PayoutRequest $payout, MonetizationService $monetization): RedirectResponse
    {
        try {
            $monetization->rejectPayout($payout, $request->input('admin_comment'));
            return back()->with('success', "Заявка на вывод #{$payout->id} отклонена, средства возвращены на баланс.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
