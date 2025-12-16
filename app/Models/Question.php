<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = [];

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }
    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }
    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
