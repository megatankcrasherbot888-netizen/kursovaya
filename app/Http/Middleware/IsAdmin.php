<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;


class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Проверяем, авторизован ли юзер и является ли он админом
        if (!Auth::check() || !Auth::user()->is_admin) {
            // Если нет, возвращаем ошибку 403 (доступ запрещен)
            abort(403, 'Доступ только для Администраторов.');
        }

        return $next($request);
    }
}
