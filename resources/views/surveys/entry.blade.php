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
            <div class="status-message" style="margin-bottom: 20px;">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="warning-message" style="margin-bottom: 20px;">
                {{ session('warning') }}
            </div>
        @endif

        <a href="{{ $backUrl }}" class="nav-link2" style="width: fit-content;">Назад</a>
        <div class="question-card">
            <h1 class="answer-text">{{ Auth::id() === $entry->user_id ? 'Ваши ответы' : 'Ответы участника: ' . ($entry->user?->name ?? 'Гость') }}</h1>
            <p class="answer-text">Опрос: {{ $entry->survey->title }}</p>
            <p class="answer-text">
                Создатель опроса:
                <a href="{{ route('user.profile', $entry->survey->user) }}"
                   style="font-weight: bold; color: {{ $entry->survey->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                    {{ $entry->survey->user->name }}
                </a>
            </p>
            @if($entry->duration)
                <p class="answer-text">
                    Время прохождения: {{ $entry->duration >= 3600 ? gmdate('H:i:s', $entry->duration) : gmdate('i:s', $entry->duration) }} {{ $entry->duration >= 3600 ? '(ч:мин:сек)' : '(мин:сек)' }}
                </p>
            @endif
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

        <a href="{{ route('surveys.results', $entry->survey->id) }}" class="nav-link1" style="width: fit-content;">
            Посмотреть общую статистику
        </a>

    </div>
</x-app-layout>
