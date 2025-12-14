<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use App\Models\Survey;
use App\Models\SurveyEntry;
use Illuminate\Support\Facades\Storage; // <-- ДОБАВИТЬ ЭТУ СТРОКУ

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request)
    {
        $user = $request->user();

        // 1. Количество созданных опросов
        $createdCount = Survey::where('user_id', $user->id)->count();

        // 2. Количество пройденных опросов (мной)
        $takenCount = SurveyEntry::where('user_id', $user->id)->count();

        // 3. Сколько раз прошли МОИ опросы (популярность)
        // Берем все мои опросы и считаем сумму их entries (прохождений)
        $receivedCount = Survey::where('user_id', $user->id)
            ->withCount('entries')
            ->get()
            ->sum('entries_count');

        return view('profile.edit', [
            'user' => $request->user(),
            'createdCount' => $createdCount,
            'takenCount' => $takenCount,
            'receivedCount' => $receivedCount,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Заполняем основные поля (имя, email) из валидированных данных
        $user->fill($request->validated());

        // --- ЛОГИКА ОБРАБОТКИ АВАТАРКИ ---

        // Проверяем, нужно ли удалить старую аватарку
// Проверяем, нужно ли удалить старую аватарку
        if ($request->has('remove_avatar') && $user->avatar_path) {
            // Убедитесь, что 'public' указан
            Storage::disk('public')->delete($user->avatar_path);
            $user->avatar_path = null;
        }

// Проверяем, загружен ли новый файл
        if ($request->file('avatar')) {
            // Если старый файл существует, удаляем его
            if ($user->avatar_path) {
                // Убедитесь, что 'public' указан
                Storage::disk('public')->delete($user->avatar_path);
            }

            // Сохраняем новый файл в папку 'avatars' на диске 'public'
            $path = $request->file('avatar')->store('avatars', 'public');

            // Обновляем путь в базе данных
            $user->avatar_path = $path;
        }
        // --- КОНЕЦ ЛОГИКИ АВАТАРКИ ---

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
