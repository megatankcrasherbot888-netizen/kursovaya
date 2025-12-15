<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth; // <-- ДОБАВИТЬ ЭТОТ ИМПОРТ

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_banned',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function surveys()
    {
        return $this->hasMany(Survey::class, 'user_id'); // user_id — поле в таблице surveys
    }

    protected static function boot()
    {
        parent::boot();

        // 2. Сделай так, чтобы при бане пользователя выбрасывало из аккаунта
        static::updated(function (User $user) {
            // Проверяем, было ли изменено поле is_banned
            if ($user->isDirty('is_banned') && $user->is_banned === true) {
                // Проверяем, что забаненный пользователь авторизован в текущей сессии
                if (Auth::check() && Auth::id() === $user->id) {
                    // ИСПРАВЛЕНИЕ: Используем фасад Session для инвалидации
                    Auth::logout();
                    request()->session()->invalidate(); // Инвалидация сессии
                    request()->session()->regenerateToken(); // Сброс токена
                }
            }
        });
    }

}
