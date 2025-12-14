<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Общая страница (редирект на опросы по умолчанию)
    public function index()
    {
        return redirect()->route('admin.surveys');
    }

    // Вкладка "ОПРОСЫ"
    public function surveys(Request $request)
    {
        $query = Survey::with('user')->latest();

        if ($request->filled('search')) {
            // Например, поиск по названию опроса
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $surveys = $query->paginate(10)->withQueryString();

        return view('admin.surveys', compact('surveys'));
    }


    // Вкладка "СОЗДАТЕЛИ"
    public function users(Request $request)
    {
        $query = User::query()
            ->withCount('surveys') // Считаем количество опросов
            ->where('is_admin', false); // Не показываем самого админа

        // Поиск по имени
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');

        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users', compact('users'));
    }

    // ----------------------------------
    // ЛОГИКА ДЕЙСТВИЙ
    // ----------------------------------

    // Блокировка/Разблокировка опроса
    public function toggleBlockSurvey(Survey $survey)
    {
        $survey->is_blocked = !$survey->is_blocked;
        $survey->save();

        $message = $survey->is_blocked ? "Опрос $survey->title заблокирован." : "Опрос $survey->title разблокирован.";
        return back()->with('success', $message);
    }

    // Удаление опроса (только для админа)
    public function destroySurvey(Survey $survey)
    {
        $survey->delete();
        return back()->with('success', "Опрос $survey->title полностью удален.");
    }

    // Бан/Разбан пользователя
    public function toggleBanUser(User $user)
    {
        $user->is_banned = !$user->is_banned;
        $user->save();

        $message = $user->is_banned ? "$user->name заблокирован." : "$user->name разблокирован.";
        return back()->with('success', $message);
    }

    // 1. ОТКРЫТИЕ СТРАНИЦЫ РЕДАКТИРОВАНИЯ
}
