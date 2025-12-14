<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];

    // Варианты ответов (для radio/checkbox)
    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }

    // --- ДОБАВЬ ЭТОТ МЕТОД ---
    // Ответы пользователей на этот вопрос
    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
