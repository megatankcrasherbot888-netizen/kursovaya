<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const CHOICE_TYPES = [
        'single_choice',
        'multiple_choice',
        'dropdown',
    ];

    public const PUBLIC_STATS_TYPES = [
        'single_choice',
        'multiple_choice',
        'dropdown',
        'rating_scale',
    ];

    public const TYPES = [
        'single_choice',
        'multiple_choice',
        'dropdown',
        'text_input',
        'file_upload',
        'rating_scale',
    ];

    protected $guarded = [];

    protected $casts = [
        'is_required' => 'boolean',
        'order' => 'integer',
        'ends_survey' => 'boolean',
        'next_question_id' => 'integer',
    ];

    public function nextQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'next_question_id');
    }

    public function isChoice(): bool
    {
        return in_array($this->type, self::CHOICE_TYPES, true);
    }

    public function isRating(): bool
    {
        return $this->type === 'rating_scale';
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }
}
