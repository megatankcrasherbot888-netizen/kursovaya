<x-app-layout>
    @php
        $avatarUrl = $user->avatar_path
            ? asset('storage/' . $user->avatar_path)
            : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
    @endphp
    <div class="profile-wrapper">
        <div class="profile-stat-card" data-aos="zoom-in" data-aos-duration="500">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар пользователя">

            <div>
                <h2 style="color: {{ $user->is_admin ? '#966EBD' : 'black' }};">
                    {{ $user->name }}
                    @if($user->is_admin)
                        (Администратор)
                    @endif
                </h2>
                <p>
                    Дата регистрации: {{ \Carbon\Carbon::parse($user->created_at)->locale('ru')->isoFormat('D MMMM YYYY') }}
                </p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="500">Статистика</h3>

        <div class="stats-container" data-aos="zoom-in" data-aos-duration="500">
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['takenCount'] }}</div>
                <p>Пройдено опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['createdCount'] }}</div>
                <p>Создано опросов</p>
            </div>
            <div class="profile-stat-card">
                <div class="stat-number">{{ $stats['receivedCount'] }}</div>
                <p>Получено ответов</p>
            </div>
        </div>

        <h3 data-aos="zoom-in" data-aos-duration="500">Созданные опросы</h3>

        @php
            $isOwner = Auth::check() && Auth::user()->id === $user->id;
        @endphp

        <div class="surveys-list">

            @forelse($createdSurveys as $survey)
                <div class="survey-card" data-aos="zoom-in" data-aos-duration="500">

                    <div class="survey-header">
                        <div>
                            <h3>
                                <a href="{{ route('surveys.show', $survey->id) }}?from_profile=1">
                                    {{ $survey->title }}
                                </a>
                            </h3>

                            @if($isOwner)
                                <div>
                                    @if($survey->access_type == 'public')
                                        <span class="badge">Публичный</span>
                                    @elseif($survey->access_type == 'registered')
                                        <span class="badge">Для зарегистрированных</span>
                                    @else
                                        <span class="badge">По ссылке</span>
                                    @endif

                                    @if($survey->is_infinite)
                                        <span class="badge">Бессрочный</span>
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

                                    <button type="submit" class="nav-link2"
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
                <p data-aos="zoom-in" data-aos-duration="500">Пользователь еще не создал ни одного опроса.</p>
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


