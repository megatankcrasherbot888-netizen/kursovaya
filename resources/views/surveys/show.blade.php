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

        <div class="builder-header-bar" style="margin-bottom: 4px;">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
                    <h1 style="font-size: 1.5rem; font-weight: 800;">{{ $survey->title }}</h1>
                    <span class="badge">Вопросов: {{ $survey->questions->count() }}</span>
                    @if($survey->isBranched())
                        <span class="badge badge-purple">С ветвлением</span>
                    @endif
                </div>
                <p style="color: var(--text-secondary); font-size: 0.92rem;">
                    Автор:
                    <a href="{{ route('user.profile', $survey->user) }}"
                       style="font-weight: 700; color: {{ $survey->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                        {{ $survey->user->name }}
                    </a>
                </p>
            </div>
            <a href="{{ $backUrl }}" class="nav-link2">← Назад</a>
        </div>

        @if($isPreview)
            <div class="warning-message" style="margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="flex: 1; min-width: 250px;">
                    <strong>Режим предпросмотра.</strong> Вы видите опрос так, как его видят респонденты. Отправка ответов отключена, просмотры не учитываются.
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link1" style="font-size: 0.85rem; padding: 6px 14px;">Редактировать</a>
                    <a href="{{ route('surveys.results', $survey->id) }}" class="nav-link2" style="font-size: 0.85rem; padding: 6px 14px;">Результаты</a>
                </div>
            </div>
        @endif

        @if($survey->isBranched())
            <div class="branch-progress-bar">
                <div class="branch-progress-header">
                    <span>Шаг <strong id="branch-step-num">1</strong></span>
                    <span id="branch-step-title" style="color: var(--text-muted); font-size: 0.85rem;">Пошаговый сценарий</span>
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
              style="display: flex; flex-direction: column; gap: 20px;">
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
                                <span style="color: #966EBD; font-size: 1.3rem; margin-left: 4px;">*</span>
                            @endif
                        </h3>
                        <p style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">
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

                    <div class="js-step-error error-message" style="display: none; margin-top: 10px;"></div>
                </div>
            @endforeach

            @if($survey->isBranched())
                <div class="branch-nav-bar">
                    <button type="button" id="branch-prev-btn" class="nav-link2" style="display: none; padding: 12px 24px;">← Назад</button>
                    <div style="display: flex; gap: 12px; align-items: center; margin-left: auto;">
                        <button type="button" id="branch-next-btn" class="nav-link1" style="padding: 12px 28px;">Далее →</button>
                        @if(!$isPreview)
                            <button type="submit" id="branch-submit-btn" class="nav-link1" style="display: none; padding: 12px 32px; font-size: 1rem;">
                                Завершить и отправить ответы
                            </button>
                        @else
                            <div id="branch-preview-end" style="display: none; align-items: center; gap: 12px;">
                                <span class="badge badge-purple" style="font-size: 0.9rem; padding: 8px 14px;">Конец ветки (предпросмотр)</span>
                                <button type="button" id="branch-restart-btn" class="nav-link2" style="padding: 10px 18px;">Начать заново</button>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                @if(!$isPreview)
                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="nav-link1" style="padding: 14px 32px; font-size: 1rem;">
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
