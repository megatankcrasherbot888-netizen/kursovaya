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

    // --- АВТОШИФРОВАНИЕ ---
    public function setValueAttribute($value)
    {
        // Если NULL (например, файл или пустой ответ) — не шифруем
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
            // Если данные старые и не зашифрованы
            return $value;
        }
    }

    // --- СВЯЗИ ---

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * [ИСПРАВЛЕНИЕ]: Основной метод связи переименован в surveyEntry.
     * Это исправляет ошибку экспорта: undefined relationship [surveyEntry].
     * Laravel ожидает имя метода в верблюжьем регистре от survey_entry_id.
     */
    public function surveyEntry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }

    /**
     * [СОВМЕСТИМОСТЬ]: Метод entry оставлен для обратной совместимости.
     * Если где-то в коде (контроллеры, blade) использовалось $answer->entry,
     * оно продолжит работать.
     */
    public function entry()
    {
        return $this->belongsTo(SurveyEntry::class, 'survey_entry_id');
    }
}
