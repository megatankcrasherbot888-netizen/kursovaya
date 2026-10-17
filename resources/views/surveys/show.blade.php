<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = request('from_profile') ? route('user.profile', $survey->user) : route('surveys.index');
        @endphp

        <div class="builder-header-bar" data-aos="zoom-in" style="margin-bottom: 4px;">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
                    <h1 style="font-size: 1.5rem; font-weight: 800;">{{ $survey->title }}</h1>
                    <span class="badge">Вопросов: {{ $survey->questions->count() }}</span>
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

        <form method="POST" action="{{ route('surveys.store_answer', $survey->id) }}" enctype="multipart/form-data" novalidate
              style="display: flex; flex-direction: column; gap: 20px;">
            @csrf
            <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">

            @foreach($survey->questions as $question)
                <div class="question-card" data-aos="zoom-in">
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
                </div>
            @endforeach

            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" class="nav-link1" style="padding: 14px 32px; font-size: 1rem;">
                    Завершить и отправить ответы
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
