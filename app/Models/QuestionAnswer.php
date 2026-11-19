<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class QuestionAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_entry_id',
        'question_id',
        'value',
    ];

    public function setValueAttribute(mixed $value): void
    {
        $this->attributes['value'] = $value === null
            ? null
            : Crypt::encryptString((string) $value);
    }

    public function getValueAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $value;
        }
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function surveyEntry(): BelongsTo
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }
}
