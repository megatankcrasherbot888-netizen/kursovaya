<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = route('surveys.index');

            if (request('from') === 'results') {
                $backUrl = route('surveys.results', $entry->survey->id);
            } elseif (request('from_profile') == 1) {
                $backUrl = route('user.profile', $entry->survey->user);
            }
        @endphp

        @if(session('success'))
            <div class="status-message">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="warning-message">
                {{ session('warning') }}
            </div>
        @endif

        <div class="survey-show-header">
            <div>
                <h1 class="answer-text" style="font-size: 1.35rem; font-weight: 700;">
                    {{ Auth::id() === $entry->user_id ? 'Ваши ответы' : 'Ответы участника: ' . ($entry->user?->name ?? 'Гость') }}
                </h1>
                <div class="entry-meta-list">
                    <span class="answer-text">Опрос: <strong>{{ $entry->survey->title }}</strong></span>
                    <span class="answer-text">
                        Создатель опроса:
                        <a href="{{ route('user.profile', $entry->survey->user) }}"
                           class="author-link {{ $entry->survey->user->is_admin ? 'is-admin' : '' }}">
                            {{ $entry->survey->user->name }}
                        </a>
                    </span>
                    @if($entry->duration)
                        <span class="answer-text tabular-nums">
                            Время прохождения: {{ $entry->duration >= 3600 ? gmdate('H:i:s', $entry->duration) : gmdate('i:s', $entry->duration) }} {{ $entry->duration >= 3600 ? '(ч:мин:сек)' : '(мин:сек)' }}
                        </span>
                    @endif
                </div>
            </div>
            <a href="{{ $backUrl }}" class="nav-link2">← Назад</a>
        </div>

        <div class="question-card">
            @forelse($entry->answers->groupBy('question_id') as $questionId => $answers)
                <div class="answer-card">
                    <h4 class="answer-text">Вопрос {{ $loop->iteration }}: {{ $answers->first()->question->title }}</h4>
                    <div>
                        @if($answers->first()->question->type === 'file_upload')
                            @foreach($answers as $answer)
                                <div class="answer-text">Файл загружен: {{ basename($answer->value) }}</div>
                            @endforeach

                        @elseif($answers->first()->question->type === 'multiple_choice')
                            <ul>
                                @foreach($answers as $answer)
                                    @php
                                        $val = $answer->value;
                                        $optionText = ctype_digit((string) $val)
                                            ? ($answer->question->options->where('id', (int) $val)->first()?->option_text ?? $val)
                                            : $val;
                                    @endphp
                                    <li class="answer-text">{{ $optionText }}</li>
                                @endforeach
                            </ul>

                        @elseif(in_array($answers->first()->question->type, ['single_choice', 'dropdown']))
                            @php
                                $val = $answers->first()->value;
                                $optionText = ctype_digit((string) $val)
                                    ? ($answers->first()->question->options->where('id', (int) $val)->first()?->option_text ?? $val)
                                    : $val;
                            @endphp
                            <div class="answer-text">{{ $optionText }}</div>

                        @else
                            <div class="answer-text">{{ $answers->first()->value }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="no-answers">Детальные ответы для этой анкеты отсутствуют.</p>
            @endforelse
        </div>

        <div>
            <a href="{{ route('surveys.results', $entry->survey->id) }}" class="nav-link1">
                Посмотреть общую статистику
            </a>
        </div>
    </div>
</x-app-layout>
