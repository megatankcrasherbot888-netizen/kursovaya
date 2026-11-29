<?php

namespace App\Http\Requests;

use App\Models\Question;
use App\Models\Survey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Survey|null $survey */
        $survey = $this->route('survey');

        if ($survey) {
            return $survey->canBeManagedBy($this->user());
        }

        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('survey') !== null;

        $startDateRules = ['required', 'date'];
        if (!$isUpdate) {
            $startDateRules[] = 'after_or_equal:today';
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'survey_type' => ['nullable', Rule::in(Survey::TYPES)],
            'access_type' => ['required', Rule::in(['public', 'registered', 'link'])],
            'start_date' => $startDateRules,
            'is_infinite' => ['boolean'],
            'end_date' => ['nullable', 'date', 'after:start_date', 'required_if:is_infinite,0'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.title' => ['required', 'string', 'max:255'],
            'questions.*.type' => ['required', Rule::in(Question::TYPES)],
            'questions.*.is_required' => ['nullable'],
            'questions.*.next_target' => ['nullable', 'string', 'max:64'],
            'questions.*.image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
            'questions.*.image_deleted' => ['nullable', Rule::in(['0', '1'])],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.text' => ['nullable', 'string', 'max:255'],
            'questions.*.options.*.next_target' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $questions = $this->input('questions', []);
            if (!is_array($questions)) {
                return;
            }

            foreach ($questions as $key => $q) {
                if (!is_array($q)) {
                    continue;
                }
                $type = $q['type'] ?? null;
                if (in_array($type, Question::CHOICE_TYPES, true)) {
                    $options = $q['options'] ?? [];
                    $hasNonEmptyOption = false;
                    if (is_array($options)) {
                        foreach ($options as $opt) {
                            $text = is_array($opt) ? ($opt['text'] ?? ($opt['option_text'] ?? '')) : (string) $opt;
                            if (trim((string) $text) !== '') {
                                $hasNonEmptyOption = true;
                                break;
                            }
                        }
                    }
                    if (!$hasNonEmptyOption) {
                        $validator->errors()->add("questions.{$key}.options", 'Для вопроса с выбором вариантов необходимо указать хотя бы один непустой вариант ответа.');
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Укажите название опроса.',
            'questions.required' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.min' => 'Добавьте хотя бы один вопрос в центральный блок.',
            'questions.*.image.image' => 'Загруженный файл должен быть изображением.',
            'questions.*.image.mimes' => 'Неверный формат изображения. Разрешены: jpeg, png, jpg, gif, webp.',
            'questions.*.title.required' => 'Заполните текст вопроса.',
            'questions.*.title.max' => 'Текст вопроса не должен превышать 255 символов.',
            'questions.*.options.*.text.max' => 'Вариант ответа не должен превышать 255 символов.',
            'questions.*.options.*.max' => 'Вариант ответа не должен превышать 255 символов.',
            'end_date.required_if' => 'Дата окончания обязательна, если опрос не является бессрочным.',
            'end_date.after' => 'Дата окончания должна быть позже даты начала.',
            'start_date.after_or_equal' => 'Дата начала опроса не может быть в прошлом.',
        ];
    }
}
