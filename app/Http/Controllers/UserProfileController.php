<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SurveyStatsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function show(User $user, SurveyStatsService $statsService): View
    {
        $isOwner = Auth::check() && Auth::id() === $user->id;

        $createdSurveys = $user->surveys()
            ->withCount('entries')
            ->where('is_blocked', false)
            ->when(!$isOwner, fn ($query) => $query->available())
            ->latest()
            ->paginate(5);

        return view('user.profile', [
            'user' => $user,
            'stats' => $statsService->getUserStats($user),
            'createdSurveys' => $createdSurveys,
        ]);
    }
}
