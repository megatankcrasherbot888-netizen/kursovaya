<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Services\SurveyStatsService;
use Carbon\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(SurveyStatsService $statsService): View
    {
        $monthStart = Carbon::now()->startOfMonth();
        $currentMonthName = mb_strtolower(Carbon::now()->locale('ru')->translatedFormat('F'));

        $popularSurveys = Survey::query()
            ->with('user')
            ->withCount('questions')
            ->withCount(['entries as monthly_entries_count' => fn ($q) => $q->where('created_at', '>=', $monthStart)])
            ->where('access_type', 'public')
            ->available()
            ->orderByDesc('monthly_entries_count')
            ->orderByDesc('views')
            ->latest()
            ->take(5)
            ->get();

        return view('main_page', [
            'popularSurveys' => $popularSurveys,
            'topUsers' => $statsService->getTopUsers(),
            'currentMonthName' => $currentMonthName,
        ]);
    }
}
