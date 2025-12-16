<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyEntry extends Model
{
    protected $guarded = [];

    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
