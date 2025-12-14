<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = [];

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // --- ДОБАВЬ ЭТОТ МЕТОД ---
    // Все прохождения этого опроса
    public function entries()
    {
        return $this->hasMany(SurveyEntry::class);
    }
    protected $casts = [
        'start_date' => 'datetime', // Автоматическое приведение к Carbon
        'end_date' => 'datetime',   // Автоматическое приведение к Carbon
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
    ];
}
