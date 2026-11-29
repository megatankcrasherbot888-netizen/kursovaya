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

        @php
            $isOwner = $isOwner ?? (Auth::check() && Auth::id() === $user->id);
            $activeTab = $activeTab ?? (($isOwner && request('tab') === 'taken') ? 'taken' : 'created');
        @endphp

        @if($isOwner)
            <div class="profile-tabs-row">
                <nav class="admin-nav profile-tabs-nav" aria-label="Разделы профиля">
                    <a href="{{ route('user.profile', $user) }}"
                       class="{{ $activeTab === 'created' ? 'active' : '' }}">
                        Созданные опросы ({{ $stats['createdCount'] }})
                    </a>
                    <a href="{{ route('user.profile', [$user, 'tab' => 'taken']) }}"
                       class="{{ $activeTab === 'taken' ? 'active' : '' }}">
                        Пройденные опросы ({{ $stats['takenCount'] }})
                    </a>
                </nav>
            </div>
        @else
            <h3 style="font-size: 1rem; font-weight: 600;">Созданные опросы</h3>
        @endif

        @if($isOwner && $activeTab === 'taken')
            <div class="surveys-list">
                @forelse($takenEntries as $entry)
                    @php
                        $takenSurvey = $entry->survey;
                        $takenAuthor = $takenSurvey->user;
                        $takenAuthorIsAdmin = (bool) ($takenAuthor?->is_admin);
                        $takenAuthorIsPro = !$takenAuthorIsAdmin && ($takenAuthor?->hasPro() ?? false);
                        $canViewResults = !$takenSurvey->is_blocked
                            && (in_array($takenSurvey->access_type, ['public', 'registered'], true) || $takenSurvey->canBeManagedBy(Auth::user()));
                        $durationSeconds = (int) ($entry->duration ?? 0);
                        $durationFormatted = $durationSeconds >= 3600 ? gmdate('H:i:s', $durationSeconds) : gmdate('i:s', $durationSeconds);
                    @endphp
                    <div class="survey-card">
                        <div class="survey-header">
                            <div>
                                <div class="survey-title-row">
                                    <h3>
                                        <a href="{{ route('surveys.entry', [$entry, 'from' => 'taken']) }}">
                                            {{ $takenSurvey->title }}
                                        </a>
                                    </h3>
                                    @if($takenSurvey->isBranched())
                                        <span class="badge badge-purple">С ветвлением</span>
                                    @endif
                                </div>

                                <div class="survey-badges-row">
                                    @if($takenAuthor)
                                        <span class="text-secondary author-inline-wrap" style="font-size: 0.82rem;">
                                            Автор:
                                            <a href="{{ route('user.profile', $takenAuthor) }}"
                                               class="author-link {{ $takenAuthorIsAdmin ? 'user-name-admin is-admin' : ($takenAuthorIsPro ? 'user-name-pro is-pro' : '') }}">
                                                {{ $takenAuthor->name }}
                                            </a>
                                            @if($takenAuthorIsAdmin)
                                                <span class="badge-admin">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                                    Админ
                                                </span>
                                            @elseif($takenAuthorIsPro)
                                                <span class="badge-pro">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                                                    PRO
                                                </span>
                                            @endif
                                        </span>
                                    @endif
                                    <span class="badge tabular-nums">Время: {{ $durationFormatted }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="survey-actions">
                            <div class="survey-actions-left">
                                <a href="{{ route('surveys.entry', [$entry, 'from' => 'taken']) }}" class="nav-link1">
                                    Мои ответы
                                </a>

                                @if($canViewResults)
                                    <a href="{{ route('surveys.results', ['survey' => $takenSurvey, 'from' => 'taken']) }}" class="nav-link2">
                                        Результаты
                                    </a>
                                @endif
                            </div>

                            <span class="survey-date">
                                Пройдено: {{ $entry->created_at->locale('ru')->isoFormat('D MMMM YYYY, HH:mm') }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="no-answers">Вы еще не прошли ни одного опроса.</p>
                @endforelse

                @include('partials.pagination', ['items' => $takenEntries])
            </div>
        @else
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

                                    <button type="button"
                                            class="nav-link2 js-open-share"
                                            data-share-url="{{ route('surveys.show', $survey) }}"
                                            data-share-title="{{ $survey->title }}"
                                            data-share-id="{{ $survey->id }}">
                                        <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
                                        Поделиться
                                    </button>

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
        @endif
    </div>
</x-app-layout>
