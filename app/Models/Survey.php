<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
    ];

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

    // Вспомогательные методы статусов
    public function isReportPending(): bool
    {
        return $this->ai_report_status === 'pending';
    }

    public function isReportCompleted(): bool
    {
        return $this->ai_report_status === 'completed';
    }

    public function isReportFailed(): bool
    {
        return $this->ai_report_status === 'failed';
    }
}
