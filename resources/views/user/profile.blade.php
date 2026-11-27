<x-app-layout>
    <div class="profile-wrapper">
        @php
            $profileIsAdmin = (bool) $user->is_admin;
            $profileIsPro = !$profileIsAdmin && $user->hasPro();
        @endphp

        <div class="profile-stat-card {{ $profileIsAdmin ? 'profile-card-admin' : ($profileIsPro ? 'profile-card-pro' : '') }}">
            <img src="{{ $user->avatar_url }}"
                 alt="{{ $user->name }}"
                 class="{{ $profileIsAdmin ? 'avatar-admin' : ($profileIsPro ? 'avatar-pro' : '') }}">

            <div>
                <h1 class="profile-user-heading">
                    <span class="{{ $profileIsAdmin ? 'user-name-admin' : ($profileIsPro ? 'user-name-pro' : '') }}">{{ $user->name }}</span>
                    @if($profileIsAdmin)
                        <span class="badge-admin">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                            Администратор
                        </span>
                    @elseif($profileIsPro)
                        <span class="badge-pro">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                            PRO
                        </span>
                    @endif
                </h1>
                <p class="text-secondary" style="margin-top: 4px;">
                    Дата регистрации: {{ $user->created_at->locale('ru')->isoFormat('D MMMM YYYY') }}
                </p>
            </div>
        </div>

        <h3 style="font-size: 1rem; font-weight: 600;">Статистика</h3>

        <div class="stats-container">
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['takenCount'] }}</div>
                <p class="text-secondary">Пройдено опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['createdCount'] }}</div>
                <p class="text-secondary">Создано опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['receivedCount'] }}</div>
                <p class="text-secondary">Получено ответов</p>
            </div>
        </div>

        <h3 style="font-size: 1rem; font-weight: 600;">Созданные опросы</h3>

        @php
            $isOwner = Auth::check() && Auth::id() === $user->id;
        @endphp

        <div class="surveys-list">
            @forelse($createdSurveys as $survey)
                <div class="survey-card">
                    <div class="survey-header">
                        <div>
                            <div class="survey-title-row">
                                <h3>
                                    <a href="{{ $isOwner ? route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from_profile' => 1]) : route('surveys.show', ['survey' => $survey, 'from_profile' => 1]) }}">
                                        {{ $survey->title }}
                                    </a>
                                </h3>
                                @if($survey->isBranched())
                                    <span class="badge badge-purple">С ветвлением</span>
                                @endif
                            </div>

                            @if($isOwner)
                                <div class="survey-badges-row">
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
                        <div class="survey-actions-left">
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

                                <form action="{{ route('surveys.destroy', $survey) }}" method="POST">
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
                <p class="no-answers">Пользователь еще не создал ни одного опроса.</p>
            @endforelse

            @include('partials.pagination', ['items' => $createdSurveys])
        </div>
    </div>
</x-app-layout>
