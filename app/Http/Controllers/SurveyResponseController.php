<?php

namespace App\Http\Controllers;

use App\Models\QuestionAnswer;
use App\Models\Survey;
use App\Models\SurveyEntry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SurveyResponseController extends Controller
{
    public function show(Survey $survey, Request $request): View|RedirectResponse
    {
        $this->ensureSurveyIsOpen($survey);

        if (Auth::check()) {
            if (Auth::id() === $survey->user_id) {
                abort(403, 'Вы не можете проходить собственный опрос.');
            }

            $existingEntry = SurveyEntry::where('survey_id', $survey->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($existingEntry) {
                $params = ['entry' => $existingEntry->id];
                if ($request->query('from_profile')) {
                    $params['from_profile'] = 1;
                }

                return redirect()->route('surveys.entry', $params)
                    ->with('warning', 'Вы уже прошли этот опрос.');
            }
        } elseif ($this->hasGuestCompleted($request, $survey)) {
            abort(403, 'Вы уже проходили этот опрос.');
        }

        $survey->load('questions.options');
        $survey->increment('views');

        session(['survey_start_' . $survey->id => now()->toIso8601String()]);

        return view('surveys.show', compact('survey'));
    }

    public function store(Request $request, Survey $survey): RedirectResponse
    {
        $this->ensureSurveyIsOpen($survey);

        if (Auth::check()) {
            if (Auth::id() === $survey->user_id) {
                abort(403, 'Вы не можете проходить собственный опрос.');
            }

            $alreadyPassed = SurveyEntry::where('survey_id', $survey->id)
                ->where('user_id', Auth::id())
                ->exists();

            if ($alreadyPassed) {
                abort(403, 'Вы уже проходили этот опрос.');
            }
        } elseif ($this->hasGuestCompleted($request, $survey)) {
            abort(403, 'Вы уже проходили этот опрос.');
        }

        $survey->load('questions');
        $this->validateAnswers($request, $survey);

        $duration = 0;
        $sessionKey = 'survey_start_' . $survey->id;
        if (session()->has($sessionKey)) {
            $startTime = Carbon::parse(session($sessionKey));
            $duration = (int) round(abs(now()->diffInSeconds($startTime)));
            session()->forget($sessionKey);
        }

        $entry = DB::transaction(function () use ($request, $survey, $duration) {
            $entry = SurveyEntry::create([
                'survey_id' => $survey->id,
                'user_id' => Auth::id(),
                'duration' => $duration,
            ]);

            $validQuestionIds = $survey->questions->pluck('id')->all();

            foreach ($request->input('answers', []) as $questionId => $answerValue) {
                if (!in_array((int) $questionId, $validQuestionIds, true)) {
                    continue;
                }

                if (is_array($answerValue)) {
                    foreach ($answerValue as $val) {
                        if ($val !== null && $val !== '') {
                            QuestionAnswer::create([
                                'survey_entry_id' => $entry->id,
                                'question_id' => $questionId,
                                'value' => $val,
                            ]);
                        }
                    }
                } elseif ($answerValue !== null && $answerValue !== '') {
                    QuestionAnswer::create([
                        'survey_entry_id' => $entry->id,
                        'question_id' => $questionId,
                        'value' => $answerValue,
                    ]);
                }
            }

            foreach ($request->file('answers', []) as $questionId => $file) {
                if (!in_array((int) $questionId, $validQuestionIds, true) || !$file) {
                    continue;
                }

                $path = $file->store('uploads', 'public');

                QuestionAnswer::create([
                    'survey_entry_id' => $entry->id,
                    'question_id' => $questionId,
                    'value' => $path,
                ]);
            }

            return $entry;
        });

        if (Auth::check()) {
            return redirect()->route('surveys.entry', $entry)
                ->with('success', 'Ответы сохранены!');
        }

        $response = redirect()->route('surveys.index')
            ->with('success', 'Опрос успешно пройден!');

        $cookieName = $this->getSurveyCookieKey($survey);
        $response->withCookie(cookie($cookieName, '1', 525600));

        $completed = json_decode((string) $request->cookie('completed_surveys', '[]'), true);
        $completed = is_array($completed) ? $completed : [];
        if (!in_array($survey->id, $completed, true)) {
            $completed[] = $survey->id;
            $response->withCookie(cookie()->make('completed_surveys', json_encode($completed), 525600));
        }

        return $response;
    }

    public function showEntry(SurveyEntry $entry): View
    {
        $entry->load(['answers.question.options', 'survey.user']);

        $isRespondent = Auth::id() === $entry->user_id;
        abort_unless($isRespondent || $entry->survey->canBeManagedBy(Auth::user()), 403);

        return view('surveys.entry', compact('entry'));
    }

    private function ensureSurveyIsOpen(Survey $survey): void
    {
        if ($survey->is_blocked && !Auth::user()?->is_admin) {
            abort(403, 'Этот опрос заблокирован администратором.');
        }

        if ($survey->start_date && $survey->start_date->isFuture() && Auth::id() !== $survey->user_id) {
            abort(403, 'Этот опрос еще не начался. Дата начала: ' . $survey->start_date->format('d.m.Y'));
        }

        if (!$survey->is_infinite && $survey->end_date && $survey->end_date->isPast()) {
            abort(403, 'Этот опрос завершен, так как наступила дата его окончания.');
        }

        if ($survey->access_type === 'registered' && !Auth::check()) {
            abort(403, 'Этот опрос доступен только авторизованным пользователям.');
        }
    }

    private function validateAnswers(Request $request, Survey $survey): void
    {
        $rules = [];
        $messages = [];

        foreach ($survey->questions as $question) {
            $field = 'answers.' . $question->id;
            $fieldRules = [$question->is_required ? 'required' : 'nullable'];

            if ($question->is_required) {
                $messages["{$field}.required"] = 'Этот вопрос обязателен.';
            }

            if ($question->type === 'file_upload') {
                $fieldRules[] = 'file';
                $fieldRules[] = 'max:2048';
                $messages["{$field}.max"] = 'Размер файла не должен превышать 2 МБ.';
            } elseif ($question->type === 'text_input') {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:5000';
                $messages["{$field}.max"] = 'Текстовый ответ не должен превышать 5000 символов.';
            } elseif ($question->type === 'multiple_choice') {
                $fieldRules[] = 'array';
            }

            $rules[$field] = $fieldRules;
        }

        $request->validate($rules, $messages);
    }

    private function getSurveyCookieKey(Survey $survey): string
    {
        return 'survey_completed_' . md5($survey->id . '_' . $survey->created_at->timestamp);
    }

    private function hasGuestCompleted(Request $request, Survey $survey): bool
    {
        $cookieValue = $request->cookie($this->getSurveyCookieKey($survey));
        if ($cookieValue && $cookieValue !== '0') {
            return true;
        }

        $completedArr = json_decode((string) $request->cookie('completed_surveys', '[]'), true);

        return is_array($completedArr) && in_array($survey->id, array_map('intval', $completedArr), true);
    }
}
