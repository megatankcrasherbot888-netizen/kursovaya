<x-app-layout>
    <div class="profile-wrapper">
        <div class="profile-stat-card">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">

            <div>
                <h1 class="{{ $user->is_admin ? 'text-brand' : '' }}" style="font-size: 1.4rem; font-weight: 700;">
                    {{ $user->name }}
                    @if($user->is_admin)
                        <span class="badge badge-purple" style="margin-left: 6px; vertical-align: middle;">Администратор</span>
                    @elseif($user->hasPro())
                        <span class="badge-pro" style="margin-left: 6px;">PRO</span>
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
