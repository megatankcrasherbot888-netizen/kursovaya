<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // --- НОВАЯ ПРОВЕРКА ---
        if ($request->user()->is_banned) {
            Auth::guard('web')->logout(); // Выкидываем его из сессии

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Ошибка, которую он увидит
            throw ValidationException::withMessages([
                'email' => __('Ваш аккаунт заблокирован администратором.'),
            ]);
        }
        // ----------------------

        $request->session()->regenerate();

        return redirect()->intended(route('main_page', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
