<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyEntry extends Model
{
    protected $guarded = [];

    // Связь с ответами (у одного прохождения много ответов)
    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    // Связь с пользователем (кто проходил)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // --- ДОБАВЬ ЭТОТ МЕТОД ---
    // Связь с самим опросом
    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
