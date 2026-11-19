<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->string('search')->trim() . '%'))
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
        $user->update(['is_banned' => !$user->is_banned]);

        $message = $user->is_banned
            ? "{$user->name} заблокирован."
            : "{$user->name} разблокирован.";

        return back()->with('success', $message);
    }
}
