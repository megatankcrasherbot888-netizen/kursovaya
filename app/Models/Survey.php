<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Survey extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Survey $survey) {
            $disk = Storage::disk('public');

            foreach ($survey->questions()->whereNotNull('image_path')->pluck('image_path') as $path) {
                $disk->delete($path);
            }

            $fileAnswers = QuestionAnswer::query()
                ->whereHas('question', fn (Builder $q) => $q
                    ->where('survey_id', $survey->id)
                    ->where('type', 'file_upload'))
                ->get();

            foreach ($fileAnswers as $answer) {
                if ($answer->value) {
                    $disk->delete($answer->value);
                }
            }
        });
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SurveyEntry::class);
    }

    public function canBeManagedBy(?User $user): bool
    {
        return $user !== null && ($user->id === $this->user_id || $user->is_admin);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_blocked', false)
            ->where('start_date', '<=', now())
            ->where(function (Builder $q) {
                $q->whereNull('end_date')
                    ->orWhere('is_infinite', true)
                    ->orWhere('end_date', '>', now());
            });
    }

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
