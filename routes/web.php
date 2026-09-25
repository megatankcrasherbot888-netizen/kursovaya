<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SurveyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\IsAdmin;
use App\Http\Controllers\SurveyAiReportController;


Route::get('/', [SurveyController::class, 'mainPage'])->name('main_page');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/surveys/create', [SurveyController::class, 'create'])->name('surveys.create');
    Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
    Route::put('/surveys/{survey}', [SurveyController::class, 'store'])->name('surveys.update');
    Route::get('/surveys/entries/{entry_id}', [SurveyController::class, 'showEntry'])
        ->name('surveys.entry');
    Route::delete('/surveys/{id}', [SurveyController::class, 'destroy'])
        ->name('surveys.destroy');
    Route::get('/surveys/download/{answer}', [SurveyController::class, 'downloadAnswer'])
        ->name('surveys.download');
    Route::get('/surveys/{id}/export/{format}', [SurveyController::class, 'export'])
        ->name('surveys.export');
});

Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');

Route::get('/surveys/{id}', [SurveyController::class, 'show'])->name('surveys.show');

Route::post('/surveys/{id}', [SurveyController::class, 'storeAnswer'])->name('surveys.store_answer');

Route::get('/surveys/{id}/results', [SurveyController::class, 'results'])
    ->middleware('auth')
    ->name('surveys.results');


Route::middleware(['auth', IsAdmin::class])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');

    Route::get('/surveys', [AdminController::class, 'surveys'])->name('admin.surveys');
    Route::post('/surveys/{survey}/toggle-block', [AdminController::class, 'toggleBlockSurvey'])->name('admin.survey.toggle_block');
    Route::delete('/surveys/{survey}', [AdminController::class, 'destroySurvey'])->name('admin.survey.destroy');

    Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
    Route::post('/users/{user}/toggle-ban', [AdminController::class, 'toggleBanUser'])->name('admin.user.toggle_ban');
});

Route::get('/surveys/{survey}/get-link', [App\Http\Controllers\SurveyController::class, 'getLink'])
    ->name('surveys.get-link')
    ->middleware('auth');

Route::get('/users/{user}', [SurveyController::class, 'userProfile'])->name('user.profile');
require __DIR__.'/auth.php';

Route::middleware(['auth'])->group(function () {
    Route::post('/surveys/{survey}/generate-ai-report', [SurveyAiReportController::class, 'generate'])->name('surveys.ai-report.generate');
    Route::get('/surveys/{survey}/ai-report-status', [SurveyAiReportController::class, 'status'])->name('surveys.ai-report.status');
});
