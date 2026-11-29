<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SurveyAiReportController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\SurveyResponseController;
use App\Http\Controllers\SurveyResultsController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\YooKassaWebhookController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('main_page');
Route::get('/users/{user}', [UserProfileController::class, 'show'])->name('user.profile');

Route::middleware('auth')->group(function () {
    // Личный кабинет
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Управление опросами (до динамического /surveys/{survey})
    Route::get('/surveys/create', [SurveyController::class, 'create'])->name('surveys.create');
    Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
    Route::put('/surveys/{survey}', [SurveyController::class, 'update'])->name('surveys.update');
    Route::delete('/surveys/{survey}', [SurveyController::class, 'destroy'])->name('surveys.destroy');
    Route::get('/surveys/{survey}/get-link', [SurveyController::class, 'getLink'])->name('surveys.get-link');

    // Просмотр своих ответов, результаты, файлы и экспорт
    Route::get('/surveys/entries/{entry}', [SurveyResponseController::class, 'showEntry'])->name('surveys.entry');
    Route::get('/surveys/download/{answer}', [SurveyResultsController::class, 'downloadAnswer'])->name('surveys.download');
    Route::get('/surveys/{survey}/export/{format}', [SurveyResultsController::class, 'export'])->name('surveys.export');

    // ИИ-отчет
    Route::post('/surveys/{survey}/generate-ai-report', [SurveyAiReportController::class, 'generate'])
        ->middleware('throttle:10,1')
        ->name('surveys.ai-report.generate');
    Route::get('/surveys/{survey}/ai-report-status', [SurveyAiReportController::class, 'status'])->name('surveys.ai-report.status');

    // Биллинг и монетизация
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/subscribe/yookassa', [BillingController::class, 'subscribeYooKassa'])
        ->middleware('throttle:15,1')
        ->name('billing.subscribe.yookassa');
    Route::get('/billing/return/{payment}', [BillingController::class, 'returnFromYooKassa'])->name('billing.return');
    Route::get('/billing/mock/{payment}', [BillingController::class, 'mockCheckout'])->name('billing.mock_checkout');
    Route::post('/billing/mock/{payment}/confirm', [BillingController::class, 'mockConfirm'])->name('billing.mock_confirm');
    Route::post('/billing/subscribe/balance', [BillingController::class, 'subscribeFromBalance'])
        ->middleware('throttle:15,1')
        ->name('billing.subscribe.balance');
    Route::post('/billing/payments/{payment}/cancel', [BillingController::class, 'cancelPayment'])->name('billing.payment.cancel');
    Route::post('/billing/payout', [BillingController::class, 'requestPayout'])
        ->middleware('throttle:15,1')
        ->name('billing.payout.store');
});

// Публичный вебхук ЮKassa
Route::post('/webhooks/yookassa', [YooKassaWebhookController::class, 'handle'])->name('webhooks.yookassa');

// Каталог и прохождение опросов
Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');
Route::get('/surveys/{survey}', [SurveyResponseController::class, 'show'])->name('surveys.show');
Route::get('/surveys/{survey}/results', [SurveyResultsController::class, 'show'])->name('surveys.results');
Route::get('/surveys/{survey}/results-live', [SurveyResultsController::class, 'liveData'])
    ->middleware('throttle:60,1')
    ->name('surveys.results.live');
Route::post('/surveys/{survey}', [SurveyResponseController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('surveys.store_answer');

// Админ-панель
Route::middleware(['auth', IsAdmin::class])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/surveys', [AdminController::class, 'surveys'])->name('admin.surveys');
    Route::post('/surveys/{survey}/toggle-block', [AdminController::class, 'toggleBlockSurvey'])->name('admin.survey.toggle_block');
    Route::delete('/surveys/{survey}', [AdminController::class, 'destroySurvey'])->name('admin.survey.destroy');

    Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('/users/{user}/toggle-ban', [AdminController::class, 'toggleBanUser'])->name('admin.user.toggle_ban');

    Route::get('/finance', [AdminController::class, 'finance'])->name('admin.finance');
    Route::post('/payouts/{payout}/approve', [AdminController::class, 'approvePayout'])->name('admin.payout.approve');
    Route::post('/payouts/{payout}/reject', [AdminController::class, 'rejectPayout'])->name('admin.payout.reject');
});

require __DIR__ . '/auth.php';
