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

    public function entries()
    {
        return $this->hasMany(SurveyEntry::class);
    }
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
    ];
}
