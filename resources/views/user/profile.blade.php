<x-app-layout>
    <div class="profile-wrapper">
        <div class="profile-stat-card">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">

            <div>
                <h2 style="color: {{ $user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                    {{ $user->name }}
                    @if($user->is_admin)
                        (Администратор)
                    @endif
                </h2>
                <p style="color: var(--text-secondary);">
                    Дата регистрации: {{ $user->created_at->locale('ru')->isoFormat('D MMMM YYYY') }}
                </p>
            </div>
        </div>

        <h3>Статистика</h3>

        <div class="stats-container">
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['takenCount'] }}</div>
                <p style="color: var(--text-secondary);">Пройдено опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['createdCount'] }}</div>
                <p style="color: var(--text-secondary);">Создано опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['receivedCount'] }}</div>
                <p style="color: var(--text-secondary);">Получено ответов</p>
            </div>
        </div>

        <h3>Созданные опросы</h3>

        @php
            $isOwner = Auth::check() && Auth::id() === $user->id;
        @endphp

        <div class="surveys-list">
            @forelse($createdSurveys as $survey)
                <div class="survey-card">
                    <div class="survey-header">
                        <div>
                            <h3>
                                <a href="{{ $isOwner ? route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from_profile' => 1]) : route('surveys.show', ['survey' => $survey, 'from_profile' => 1]) }}">
                                    {{ $survey->title }}
                                </a>
                                @if($survey->isBranched())
                                    <span class="badge badge-purple" style="font-size: 0.75rem; vertical-align: middle; margin-left: 6px;">С ветвлением</span>
                                @endif
                            </h3>

                            @if($isOwner)
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    @if($survey->access_type === 'public')
                                        <span class="badge">Публичный</span>
                                    @elseif($survey->access_type === 'registered')
                                        <span class="badge">Для зарегистрированных</span>
                                    @else
                                        <span class="badge">По ссылке</span>
                                    @endif

                                    @if($survey->is_infinite)
                                        <span class="badge badge-purple">Бессрочный</span>
                                    @endif

                                    @if($survey->is_blocked)
                                        <span class="badge-blocked">Заблокирован</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="survey-actions">
                        <div>
                            @if($isOwner)
                                <a href="{{ route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from_profile' => 1]) }}" class="nav-link2">
                                    Предпросмотр
                                </a>

                                <a href="{{ route('surveys.results', ['survey' => $survey, 'from' => 'my']) }}" class="nav-link1">
                                    Результаты
                                </a>

                                <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link2">
                                    Редактировать
                                </a>

                                <form action="{{ route('surveys.destroy', $survey) }}" method="POST" style="display: inline-block;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-glass"
                                            onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                        Удалить
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('surveys.show', ['survey' => $survey, 'from_profile' => 1]) }}" class="nav-link1">Пройти</a>
                                <a href="{{ route('surveys.results', ['survey' => $survey, 'from_profile' => 1]) }}" class="nav-link2">Результаты</a>
                            @endif
                        </div>

                        <span class="survey-date">
                            {{ ($survey->start_date ?? $survey->created_at)->locale('ru')->isoFormat('D MMMM YYYY') }}
                        </span>
                    </div>
                </div>
            @empty
                <p style="color: var(--text-muted);">Пользователь еще не создал ни одного опроса.</p>
            @endforelse

            @include('partials.pagination', ['items' => $createdSurveys])
        </div>
    </div>
</x-app-layout>
