<x-app-layout>
    @php
        $cleanName = trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $user->name)) ?: 'U';
        $words = preg_split('/\s+/u', $cleanName);
        $initials = count($words) >= 2
            ? mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
            : mb_strtoupper(mb_substr($words[0], 0, 2));
        $svgAvatar = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="50" fill="#966EBD"/><text x="50" y="53" font-family="Arial, sans-serif" font-size="40" font-weight="bold" fill="#ffffff" text-anchor="middle" dominant-baseline="central">' . $initials . '</text></svg>');

        $avatarUrl = $user->avatar_path
            ? asset('storage/' . $user->avatar_path)
            : $svgAvatar;
    @endphp
    <div class="profile-wrapper">
        <div class="profile-stat-card" data-aos="zoom-in" data-aos-duration="300">
            <img src="{{ $avatarUrl }}" alt="{{ $user->name }}">

            <div>
                <h2 style="color: {{ $user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                    {{ $user->name }}
                    @if($user->is_admin)
                        (Администратор)
                    @endif
                </h2>
                <p style="color: var(--text-secondary);">
                    Дата регистрации: {{ \Carbon\Carbon::parse($user->created_at)->locale('ru')->isoFormat('D MMMM YYYY') }}
                </p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="300">Статистика</h3>

        <div class="stats-container" data-aos="zoom-in" data-aos-duration="300">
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

        <h3 data-aos="zoom-in" data-aos-duration="300">Созданные опросы</h3>

        @php
            $isOwner = Auth::check() && Auth::user()->id === $user->id;
        @endphp

        <div class="surveys-list">
            @forelse($createdSurveys as $survey)
                <div class="survey-card" data-aos="zoom-in" data-aos-duration="300">
                    <div class="survey-header">
                        <div>
                            <h3>
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1">
                                    {{ $survey->title }}
                                </a>
                            </h3>

                            @if($isOwner)
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    @if($survey->access_type == 'public')
                                        <span class="badge">Публичный</span>
                                    @elseif($survey->access_type == 'registered')
                                        <span class="badge">Для зарегистрированных</span>
                                    @else
                                        <span class="badge">По ссылке</span>
                                    @endif

                                    @if($survey->is_infinite)
                                        <span class="badge badge-purple">Бессрочный</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="survey-actions">
                        <div>
                            @if($isOwner)
                                <a href="{{ route('surveys.results', ['id' => $survey->id, 'from' => 'my']) }}" class="nav-link1">
                                    Результаты
                                </a>

                                <form action="{{ route('surveys.destroy', $survey->id) }}" method="POST" style="display: inline-block;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-glass"
                                            onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                        Удалить
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1" class="nav-link1">Пройти</a>
                                <a href="{{ route('surveys.results', $survey->id) }}?from_profile=1" class="nav-link2">Результаты</a>
                            @endif
                        </div>

                        <span class="survey-date">
                            {{ \Carbon\Carbon::parse($survey->start_date)->locale('ru')->isoFormat('D MMMM YYYY') }}
                        </span>
                    </div>
                </div>
            @empty
                <p style="color: var(--text-muted);">Пользователь еще не создал ни одного опроса.</p>
            @endforelse

            @if(isset($createdSurveys))
                <div class="pagination-wrapper">
                    <div class="pagination-desktop">
                        {{ $createdSurveys->onEachSide(2)->links('vendor.pagination.custom') }}
                    </div>
                    <div class="pagination-mobile">
                        {{ $createdSurveys->onEachSide(1)->links('vendor.pagination.custom') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
