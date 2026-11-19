<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Services\SurveyStatsService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(SurveyStatsService $statsService): View
    {
        return view('main_page', [
            'totalSurveysCount' => Survey::count(),
            'topUsers' => $statsService->getTopUsers(),
        ]);
    }
}
