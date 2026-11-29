<x-app-layout>
    <div class="question-container">
        @php
            $isPreview = $isPreview ?? false;
            $backUrl = match (true) {
                request('from') === 'admin' => route('admin.surveys'),
                request('from') === 'my' => route('surveys.index', ['my' => 1]),
                (bool) request('from_profile') => route('user.profile', $survey->user),
                default => route('surveys.index'),
            };
        @endphp

        <div class="survey-show-header">
            <div>
                <div class="survey-show-meta">
                    <h1>{{ $survey->title }}</h1>
                    <span class="badge">Вопросов: {{ $survey->questions->count() }}</span>
                    @if($survey->isBranched())
                        <span class="badge badge-purple">С ветвлением</span>
                    @endif
                </div>
                @php
                    $authorIsAdmin = (bool) $survey->user->is_admin;
                    $authorIsPro = !$authorIsAdmin && $survey->user->hasPro();
                @endphp
                <p class="survey-author-line">
                    Автор:
                    <a href="{{ route('user.profile', $survey->user) }}"
                       class="author-link {{ $authorIsAdmin ? 'user-name-admin is-admin' : ($authorIsPro ? 'user-name-pro is-pro' : '') }}">
                        {{ $survey->user->name }}
                    </a>
                    @if($authorIsAdmin)
                        <span class="badge-admin">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                            Админ
                        </span>
                    @elseif($authorIsPro)
                        <span class="badge-pro">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                            ПРО
                        </span>
                    @endif
                </p>
            </div>
            <a href="{{ $backUrl }}" class="nav-link2">← Назад</a>
        </div>

        @if($isPreview)
            <div class="warning-message">
                <div class="preview-banner-text">
                    <strong>Режим предпросмотра.</strong> Вы видите опрос так, как его видят респонденты. Отправка ответов отключена, просмотры не учитываются.
                </div>
                <div class="preview-banner-actions">
                    <a href="{{ route('surveys.create', array_filter(['edit' => $survey->id, 'from' => request('from')])) }}" class="nav-link1 btn-sm">Редактировать</a>
                    <a href="{{ route('surveys.results', array_filter(['survey' => $survey->id, 'from' => request('from')])) }}" class="nav-link2 btn-sm">Результаты</a>
                </div>
            </div>
        @endif

        @if($survey->isBranched())
            <div class="branch-progress-bar">
                <div class="branch-progress-header">
                    <span>Шаг <strong id="branch-step-num">1</strong></span>
                    <span id="branch-step-title" class="branch-progress-subtitle">Пошаговый сценарий</span>
                </div>
                <div class="branch-progress-track">
                    <div id="branch-progress-fill" class="branch-progress-fill" style="width: 25%;"></div>
                </div>
            </div>
        @endif

        <form id="{{ $survey->isBranched() ? 'branched-survey-form' : 'survey-form' }}"
              data-survey-id="{{ $survey->id }}"
              data-is-preview="{{ $isPreview ? '1' : '0' }}"
              data-has-validation-errors="{{ $errors->any() ? '1' : '0' }}"
              @if($survey->isBranched()) data-branched="1" @endif
              @if(!$isPreview) method="POST" action="{{ route('surveys.store_answer', $survey->id) }}" @else onsubmit="return false;" @endif
              enctype="multipart/form-data" novalidate
              class="survey-questions-form">
            @if(!$isPreview)
                @csrf
                <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">
                <div id="autosave-restore-bar" class="autosave-restore-bar" style="display: none;">
                    <span>Восстановлены несохранённые ответы</span>
                    <button type="button" id="autosave-reset-btn" class="nav-link2 btn-sm">Сбросить ответы</button>
                </div>
            @endif

            @foreach($survey->questions as $question)
                <div class="question-card"
                     data-question-id="{{ $question->id }}"
                     data-question-type="{{ $question->type }}"
                     data-required="{{ $question->is_required ? '1' : '0' }}">
                    <div class="question-header">
                        <h3 class="question-title">
                            <span class="question-number-prefix">Вопрос {{ $loop->iteration }}</span>
                            {{ $question->title }}
                            @if($question->is_required)
                                <span class="text-brand">*</span>
                            @endif
                        </h3>
                        <p class="question-type-hint">
                            @if($question->type === 'single_choice') Один вариант ответа
                            @elseif($question->type === 'multiple_choice') Несколько вариантов
                            @elseif($question->type === 'dropdown') Выпадающий список
                            @elseif($question->type === 'text_input') Развернутый ответ
                            @elseif($question->type === 'file_upload') Загрузка файла
                            @elseif($question->type === 'rating_scale') Оценка по шкале от 1 до 10
                            @endif
                        </p>

                        @if($question->image_path)
                            <div class="question-image-wrapper">
                                <img src="{{ asset('storage/' . $question->image_path) }}"
                                     alt="Изображение вопроса"
                                     class="question-image">
                            </div>
                        @endif
                    </div>

                    @if($question->type === 'single_choice')
                        <div class="options-grid">
                            @foreach($question->options as $option)
                                <div class="option-item">
                                    <label>
                                        <input type="radio"
                                               name="answers[{{ $question->id }}]"
                                               value="{{ $option->id }}"
                                            {{ $question->is_required ? 'required' : '' }}
                                            {{ old("answers.{$question->id}") == $option->id ? 'checked' : '' }}>
                                        <span>{{ $option->option_text }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                    @elseif($question->type === 'multiple_choice')
                        <div class="options-grid">
                            @foreach($question->options as $option)
                                <div class="option-item">
                                    <label>
                                        <input type="checkbox"
                                               name="answers[{{ $question->id }}][]"
                                               value="{{ $option->id }}"
                                            {{ is_array(old("answers.{$question->id}")) && in_array($option->id, old("answers.{$question->id}")) ? 'checked' : '' }}>
                                        <span>{{ $option->option_text }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>

                    @elseif($question->type === 'dropdown')
                        <select name="answers[{{ $question->id }}]" class="form-control" {{ $question->is_required ? 'required' : '' }}>
                            <option value="" disabled {{ old("answers.{$question->id}") ? '' : 'selected' }}>Выберите вариант...</option>
                            @foreach($question->options as $option)
                                <option value="{{ $option->id }}" {{ old("answers.{$question->id}") == $option->id ? 'selected' : '' }}>
                                    {{ $option->option_text }}
                                </option>
                            @endforeach
                        </select>

                    @elseif($question->type === 'text_input')
                        <textarea name="answers[{{ $question->id }}]"
                                  rows="4"
                                  placeholder="Введите ваш ответ здесь..."
                                  class="form-control"
                                  {{ $question->is_required ? 'required' : '' }}>{{ old("answers.{$question->id}") }}</textarea>

                    @elseif($question->type === 'file_upload')
                        <input type="file"
                               name="answers[{{ $question->id }}]"
                               class="form-control"
                            {{ $question->is_required ? 'required' : '' }}>

                    @elseif($question->type === 'rating_scale')
                        <div class="rating-scale-wrapper">
                            <div class="rating-scale-grid" role="radiogroup" aria-label="{{ $question->title }}">
                                @for($score = 1; $score <= 10; $score++)
                                    <label class="rating-scale-tile">
                                        <input type="radio"
                                               class="sr-only"
                                               name="answers[{{ $question->id }}]"
                                               value="{{ $score }}"
                                               {{ $question->is_required ? 'required' : '' }}
                                               {{ (string) old("answers.{$question->id}") === (string) $score ? 'checked' : '' }}>
                                        <span>{{ $score }}</span>
                                    </label>
                                @endfor
                            </div>
                            <div class="rating-scale-labels">
                                <span>1 — Очень плохо</span>
                                <span>10 — Отлично</span>
                            </div>
                        </div>
                    @endif

                    @error("answers.{$question->id}")
                    <div class="error-message">{{ $message }}</div>
                    @enderror

                    <div class="js-step-error error-message" style="display: none;"></div>
                </div>
            @endforeach

            @if($survey->isBranched())
                <div class="branch-nav-bar">
                    <button type="button" id="branch-prev-btn" class="nav-link2" style="display: none;">← Назад</button>
                    <div class="branch-nav-right">
                        <button type="button" id="branch-next-btn" class="nav-link1">Далее →</button>
                        @if(!$isPreview)
                            <button type="submit" id="branch-submit-btn" class="nav-link1 btn-lg" style="display: none;">
                                Завершить и отправить ответы
                            </button>
                        @else
                            <div id="branch-preview-end" class="branch-preview-end">
                                <span class="badge badge-purple">Конец ветки (предпросмотр)</span>
                                <button type="button" id="branch-restart-btn" class="nav-link2">Начать заново</button>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                @if(!$isPreview)
                    <div class="survey-submit-row">
                        <button type="submit" class="nav-link1 btn-lg">
                            Завершить и отправить ответы
                        </button>
                    </div>
                @endif
            @endif
        </form>
    </div>

    @if($survey->isBranched())
        @php
            $branchQuestionsData = $survey->questions->sortBy('order')->values()->map(function ($q) {
                return [
                    'id' => $q->id,
                    'type' => $q->type,
                    'is_required' => (bool) $q->is_required,
                    'next_question_id' => $q->next_question_id,
                    'ends_survey' => (bool) $q->ends_survey,
                    'options' => $q->options->map(function ($o) {
                        return [
                            'id' => $o->id,
                            'next_question_id' => $o->next_question_id,
                            'ends_survey' => (bool) $o->ends_survey,
                        ];
                    })->values()->all(),
                ];
            })->values()->all();
        @endphp
        <script>
            window.branchedSurveyConfig = {
                isPreview: {{ $isPreview ? 'true' : 'false' }},
                questions: {!! json_encode($branchQuestionsData) !!},
            };
        </script>
    @endif
</x-app-layout>
