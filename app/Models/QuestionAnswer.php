<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class QuestionAnswer extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $fillable = [
        'survey_entry_id',
        'question_id',
        'value',
    ];

    public function setValueAttribute($value)
    {
        if ($value === null) {
            $this->attributes['value'] = null;
            return;
        }

        $this->attributes['value'] = Crypt::encryptString($value);
    }

    public function getValueAttribute($value)
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    // --- СВЯЗИ ---

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function surveyEntry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }


    public function entry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }
}
