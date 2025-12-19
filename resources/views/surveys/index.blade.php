<x-app-layout>
    @if(session('link'))
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                let link = "{{ session('link') }}";
                prompt("Опрос успешно создан! Скопируйте ссылку для доступа:", link);
            });
        </script>
    @endif
    <div class="page-grid">

        <aside class="sidebar-menu">
            <a href="{{ route('surveys.index') }}"
               class="sidebar-link {{ !request()->has('my') ? 'active' : '' }}">
                Опросы пользователей
            </a>

            @auth
                <a href="{{ route('surveys.index', ['my' => 1]) }}"
                   class="sidebar-link {{ request()->has('my') ? 'active' : '' }}">
                    Мои опросы
                </a>
            @endauth
        </aside>

        <main>
            <form method="GET" action="{{ route('surveys.index') }}" class="filter-bar">
                @if(request()->has('my'))
                    <input type="hidden" name="my" value="1">
                @endif

                <input type="text" name="search" class="search-input" placeholder="Поиск"
                       value="{{ request('search') }}">
                <button type="submit" class="nav-link1">Найти</button>

                <select name="filter" onchange="this.form.submit()">
                    <option value="all" {{ request('filter') == 'all' ? 'selected' : '' }}>Все время</option>
                    <option value="today" {{ request('filter') == 'today' ? 'selected' : '' }}>Сегодня</option>
                    <option value="week" {{ request('filter') == 'week' ? 'selected' : '' }}>Эта неделя</option>
                    <option value="month" {{ request('filter') == 'month' ? 'selected' : '' }}>Этот месяц</option>
                </select>

                <select name="sort" onchange="this.form.submit()">
                    <option value="new" {{ request('sort') == 'new' ? 'selected' : '' }}>Сначала новые</option>
                    <option value="old" {{ request('sort') == 'old' ? 'selected' : '' }}>Сначала старые</option>
                </select>

            </form>

            <div class="surveys-list">
                @forelse($surveys as $survey)
                    @php
                        $isCompleted = in_array($survey->id, $completedSurveyIds ?? []);
                    @endphp

                    <div class="survey-card" data-aos="zoom-in">

                        <div class="survey-header">
                            <div>
                                <h3>
                                    <a href="{{ route('surveys.show', $survey->id) }}">
                                        {{ $survey->title }}
                                    </a>
                                </h3>


                                @if(request()->has('my'))
                                    <div>
                                        @if($survey->access_type == 'public')
                                            <span class="badge">Публичный</span>
                                        @elseif($survey->access_type == 'registered')
                                            <span class="badge">Для зарегистрированных</span>
                                        @else
                                            <button class="badge js-get-link" data-id="{{ $survey->id }}" style="border: none; cursor: pointer">По ссылке (получить ссылку)</button>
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
                                @if(request()->has('my'))
                                    <a href="{{ route('surveys.results', ['id' => $survey->id] + (request('my') ? ['my' => 1] : []) + (request('from_profile') ? ['from_profile' => 1] : [])) }}" class="nav-link1">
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
                                    @if($isCompleted)
                                        <a href="{{ route('surveys.show', $survey->id) }}" style="{{ $isCompleted ? 'background-color: white; color: black;' : '' }}" class="nav-link1">
                                            Пройдено
                                        </a>
                                    @else
                                        <a href="{{ route('surveys.show', $survey->id) }}" class="nav-link1">
                                            Пройти
                                        </a>
                                    @endif

                                    <a href="{{ route('surveys.results', $survey->id)}}" class="nav-link2">
                                        Результаты
                                    </a>

                                @endif
                            </div>

                            <span class="survey-date">
                                {{ \Carbon\Carbon::parse($survey->start_date)->locale('ru')->isoFormat('D MMMM YYYY') }}
                            </span>
                        </div>

                    </div>

                @empty
                    <div>
                        @if(request()->has('my'))
                            <h3>У вас пока нет созданных опросов</h3>
                            <p>Нажмите "Создать опрос" в шапке сайта, чтобы начать.</p>
                        @else
                            <h3>Опросов не найдено</h3>
                            <p>Попробуйте изменить фильтры поиска.</p>
                        @endif
                    </div>

                @endforelse
            </div>
            <div class="pagination-wrapper">

                <div class="pagination-desktop">
                    {{ $surveys->onEachSide(2)->links('vendor.pagination.custom') }}
                </div>

                <div class="pagination-mobile">
                    {{ $surveys->onEachSide(1)->links('vendor.pagination.custom') }}
                </div>

            </div>


        </main>

        <aside>
            <div class="top-users-card">
                <h4>Топ пользователей:</h4>
                <p class="subtitle">по пройденным опросам за месяц</p>
                @foreach($topUsers as $user)
                    <div class="user-row" data-aos="zoom-in">
                        <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                        <div class="user-info">
                            <a href="{{ route('user.profile', $user['id']) }}">
                        <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'black' }};">
                            {{ $user['name'] }}
                        </span>
                            </a>
                        </div>
                        <div class="user-score">{{ $user['count'] }}</div>
                    </div>
                @endforeach
            </div>
        </aside>

    </div>
</x-app-layout>
