<x-app-layout>
    <div class="question-container">
        @php
            $backUrl = route('surveys.index');

            if (request('from') === 'results') {
                $backUrl = route('surveys.results', $entry->survey->id);
            } elseif (request('from') === 'taken' && $entry->user) {
                $backUrl = route('user.profile', [$entry->user, 'tab' => 'taken']);
            } elseif (request('from_profile') == 1) {
                $backUrl = route('user.profile', $entry->survey->user);
            }

            $canViewResults = !$entry->survey->is_blocked
                && (in_array($entry->survey->access_type, ['public', 'registered'], true) || $entry->survey->canBeManagedBy(Auth::user()));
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
                    @php
                        $entryAuthorIsAdmin = (bool) $entry->survey->user->is_admin;
                        $entryAuthorIsPro = !$entryAuthorIsAdmin && $entry->survey->user->hasPro();
                    @endphp
                    <span class="answer-text author-inline-wrap">
                        Создатель опроса:
                        <a href="{{ route('user.profile', $entry->survey->user) }}"
                           class="author-link {{ $entryAuthorIsAdmin ? 'user-name-admin is-admin' : ($entryAuthorIsPro ? 'user-name-pro is-pro' : '') }}">
                            {{ $entry->survey->user->name }}
                        </a>
                        @if($entryAuthorIsAdmin)
                            <span class="badge-admin">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                Админ
                            </span>
                        @elseif($entryAuthorIsPro)
                            <span class="badge-pro">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                                PRO
                            </span>
                        @endif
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

                        @elseif($answers->first()->question->type === 'rating_scale')
                            <span class="badge badge-purple tabular-nums">Оценка: {{ $answers->first()->value }} / 10</span>

                        @else
                            <div class="answer-text">{{ $answers->first()->value }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="no-answers">Детальные ответы для этой анкеты отсутствуют.</p>
            @endforelse
        </div>

        @if($canViewResults)
            <div>
                <a href="{{ route('surveys.results', $entry->survey->id) }}" class="nav-link1">
                    Посмотреть общую статистику
                </a>
            </div>
        @endif
    </div>
</x-app-layout>
