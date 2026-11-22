<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'is_admin',
        'is_banned',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_banned' => 'boolean',
            'pro_expires_at' => 'datetime',
            'balance' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged('is_banned') && $user->is_banned && Auth::id() === $user->id) {
                Auth::logout();
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }
        });

        static::deleting(function (User $user) {
            $user->entries()->update(['user_id' => null]);
            $user->payments()->update(['user_id' => null]);
            $user->payoutRequests()->delete();
            $user->balanceTransactions()->delete();
            $user->surveys()->get()->each->delete();
        });
    }

    public function hasPro(): bool
    {
        return (bool) $this->is_admin || ($this->pro_expires_at !== null && $this->pro_expires_at->isFuture());
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }

    public function balanceTransactions(): HasMany
    {
        return $this->hasMany(BalanceTransaction::class);
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(Survey::class, 'user_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SurveyEntry::class, 'user_id');
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar_path) {
            return asset('storage/' . $this->avatar_path);
        }

        $cleanName = trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $this->name ?? '')) ?: 'U';
        $words = preg_split('/\s+/u', $cleanName);
        $initials = count($words) >= 2
            ? mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
            : mb_strtoupper(mb_substr($words[0], 0, 2));

        $safeInitials = htmlspecialchars($initials, ENT_XML1, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
            . '<defs><linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#966EBD"/><stop offset="100%" stop-color="#7B4FA6"/>'
            . '</linearGradient></defs>'
            . '<rect width="100" height="100" rx="50" fill="url(#g)"/>'
            . '<text x="50" y="53" font-family="Arial, sans-serif" font-size="40" font-weight="bold" fill="#ffffff" text-anchor="middle" dominant-baseline="central">'
            . $safeInitials
            . '</text></svg>';

        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }
}
