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
                <p class="survey-author-line">
                    Автор:
                    <a href="{{ route('user.profile', $survey->user) }}"
                       class="author-link {{ $survey->user->is_admin ? 'is-admin' : '' }}">
                        {{ $survey->user->name }}
                    </a>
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
                    <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link1 btn-sm">Редактировать</a>
                    <a href="{{ route('surveys.results', $survey->id) }}" class="nav-link2 btn-sm">Результаты</a>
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
              @if($survey->isBranched()) data-branched="1" @endif
              @if(!$isPreview) method="POST" action="{{ route('surveys.store_answer', $survey->id) }}" @else onsubmit="return false;" @endif
              enctype="multipart/form-data" novalidate
              class="survey-questions-form">
            @if(!$isPreview)
                @csrf
                <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">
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
