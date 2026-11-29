<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Survey extends Model
{
    public const TYPES = ['linear', 'branched'];

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_infinite' => 'boolean',
        'is_blocked' => 'boolean',
        'paid_milestones' => 'integer',
    ];

    public function isBranched(): bool
    {
        return $this->survey_type === 'branched';
    }

    public function resolveBranchedPath(array $submittedAnswers): \Illuminate\Support\Collection
    {
        $questions = $this->relationLoaded('questions')
            ? $this->questions
            : $this->questions()->with('options')->get();

        $ordered = $questions->sortBy('order')->values();

        if ($ordered->isEmpty()) {
            return collect();
        }

        $questionsById = $ordered->keyBy('id');
        $orderIndexMap = [];
        foreach ($ordered as $index => $q) {
            $orderIndexMap[$q->id] = $index;
        }

        $path = collect();
        $visitedIds = [];
        $currentQuestion = $ordered->first();

        while ($currentQuestion !== null) {
            $currentId = $currentQuestion->id;

            if (isset($visitedIds[$currentId])) {
                break;
            }

            $visitedIds[$currentId] = true;
            $path->push($currentQuestion);

            $nextQuestion = null;
            $shouldEnd = false;

            if (in_array($currentQuestion->type, ['single_choice', 'dropdown'], true)) {
                $chosenValue = $submittedAnswers[$currentId] ?? null;
                if (is_scalar($chosenValue) && (string) $chosenValue !== '') {
                    $option = $currentQuestion->options->first(function ($opt) use ($chosenValue) {
                        return (string) $opt->id === (string) $chosenValue;
                    });

                    if ($option) {
                        if ($option->ends_survey) {
                            $shouldEnd = true;
                        } elseif ($option->next_question_id && isset($questionsById[$option->next_question_id])) {
                            $nextQuestion = $questionsById[$option->next_question_id];
                        }
                    }
                }
            }

            if ($shouldEnd) {
                break;
            }

            if ($nextQuestion === null) {
                if ($currentQuestion->ends_survey) {
                    break;
                }
                if ($currentQuestion->next_question_id && isset($questionsById[$currentQuestion->next_question_id])) {
                    $nextQuestion = $questionsById[$currentQuestion->next_question_id];
                }
            }

            if ($nextQuestion === null) {
                $currentIndex = $orderIndexMap[$currentId] ?? null;
                if ($currentIndex !== null && isset($ordered[$currentIndex + 1])) {
                    $nextQuestion = $ordered[$currentIndex + 1];
                } else {
                    break;
                }
            }

            $currentQuestion = $nextQuestion;
        }

        return $path;
    }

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

    public function balanceTransactions(): HasMany
    {
        return $this->hasMany(BalanceTransaction::class);
    }

    public function canBeManagedBy(?User $user): bool
    {
        return $user !== null && ($user->id === $this->user_id || $user->is_admin);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_blocked', false)
            ->where(function (Builder $q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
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
