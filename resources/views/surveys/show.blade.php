<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = request('from_profile') ? route('user.profile', $survey->user) : route('surveys.index');
        @endphp
        <a href="{{ $backUrl }}" class="nav-link2">Назад</a>
        <div class="question-card">
            <h1>{{ $survey->title }}</h1>
            <p>
                Вопросов: {{ $survey->questions->count() }}
            </p>
            <p>Автор:
                {{-- Ссылка на профиль с фиолетовым именем для админа --}}
                <a href="{{ route('user.profile', $survey->user) }}"
                   style="text-decoration: none; font-weight: bold; color: {{ $survey->user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $survey->user->name }}
                </a>
            </p>
        </div>

        <form method="POST" action="{{ route('surveys.store_answer', $survey->id) }}" enctype="multipart/form-data"
              novalidate>
            @csrf
            <input type="hidden" name="from_profile" value="{{ request('from_profile') }}">

            @foreach($survey->questions as $question)
                <div class="question-card">
                    <div class="question-header">
                        <h3 class="question-title">
                <span class="question-number-prefix">
                    Вопрос {{ $loop->iteration }}:
                </span>
                            {{ $question->title }}
                            @if($question->is_required)
                                <span style="color: #966EBD; font-size: 1.4rem; margin-left: 5px;">*</span>
                            @endif
                        </h3>
                        @if($question->image_path)
                            <div class="question-image-wrapper">
                                <img src="{{ asset('storage/' . $question->image_path) }}"
                                     alt="Изображение вопроса"
                                     class="question-image">
                            </div>
                        @endif
                    </div>

                    {{-- Single Choice --}}
                    @if($question->type === 'single_choice')
                        @foreach($question->options as $option)
                            <div class="option-item">
                                <label>
                                    <input type="radio"
                                           name="answers[{{ $question->id }}]"
                                           value="{{ $option->id }}"
                                        {{ $question->is_required ? 'required' : '' }}
                                        {{ old("answers.{$question->id}") == $option->id ? 'checked' : '' }}>
                                    {{ $option->option_text }}
                                </label>
                            </div>
                        @endforeach

                        {{-- Multiple Choice --}}
                    @elseif($question->type === 'multiple_choice')
                        @foreach($question->options as $option)
                            <div class="option-item">
                                <label>
                                    <input type="checkbox"
                                           name="answers[{{ $question->id }}][]"
                                           value="{{ $option->id }}"
                                        {{ is_array(old("answers.{$question->id}")) && in_array($option->id, old("answers.{$question->id}")) ? 'checked' : '' }}>
                                    {{ $option->option_text }}
                                </label>
                            </div>
                        @endforeach

                        {{-- Dropdown --}}
                    @elseif($question->type === 'dropdown')
                        <select name="answers[{{ $question->id }}]"
                                class="form-control" {{ $question->is_required ? 'required' : '' }}>
                            <option value="">-- Выберите --</option>
                            @foreach($question->options as $option)
                                <option
                                    value="{{ $option->id }}" {{ old("answers.{$question->id}") == $option->id ? 'selected' : '' }}>
                                    {{ $option->option_text }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Textarea --}}
                    @elseif($question->type === 'text_input')
                        <textarea name="answers[{{ $question->id }}]"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Ваш ответ..."
                      {{ $question->is_required ? 'required' : '' }}>{{ old("answers.{$question->id}") }}</textarea>


                        {{-- File --}}
                        {{-- File --}}
                    @elseif($question->type === 'file_upload')
                        <input type="file"
                               name="answers[{{ $question->id }}]"
                               class="form-control"
                            {{ $question->is_required ? 'required' : '' }}>
                    @endif

                    {{-- Ошибка для поля (УДАЛЕН ДУБЛИКАТ, ОСТАВЛЕН ТОЛЬКО @error) --}}
                    @error('answers.' . $question->id)
                    <p style="color: red; margin-top: 10px;">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <button type="submit" class="nav-link1">
                Отправить ответы
            </button>
        </form>
    </div>
</x-app-layout>
