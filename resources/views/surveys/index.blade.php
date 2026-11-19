<x-app-layout>
    @if(session('link'))
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                prompt("Опрос успешно создан! Скопируйте ссылку для доступа:", @json(session('link')));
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

                    <div class="survey-card">
                        <div class="survey-header">
                            <div>
                                <h3>
                                    <a href="{{ route('surveys.show', $survey) }}">
                                        {{ $survey->title }}
                                    </a>
                                </h3>

                                @if(request()->has('my'))
                                    <div>
                                        @if($survey->access_type === 'public')
                                            <span class="badge">Публичный</span>
                                        @elseif($survey->access_type === 'registered')
                                            <span class="badge">Для зарегистрированных</span>
                                        @else
                                            <button type="button" class="badge js-get-link" data-id="{{ $survey->id }}" style="border: none; cursor: pointer">
                                                По ссылке (получить ссылку)
                                            </button>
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
                                    <a href="{{ route('surveys.results', ['survey' => $survey->id] + (request('my') ? ['my' => 1] : []) + (request('from_profile') ? ['from_profile' => 1] : [])) }}" class="nav-link1">
                                        Результаты
                                    </a>

                                    <form action="{{ route('surveys.destroy', $survey) }}" method="POST" style="display: inline-block;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="nav-link2"
                                                onclick="return confirm('Вы точно хотите удалить опрос &quot;{{ $survey->title }}&quot;? Все результаты будут потеряны!');">
                                            Удалить
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('surveys.show', $survey) }}"
                                       class="nav-link1"
                                       @if($isCompleted) style="background: var(--surface-elevated); color: var(--text-primary) !important;" @endif>
                                        {{ $isCompleted ? 'Пройдено' : 'Пройти' }}
                                    </a>

                                    <a href="{{ route('surveys.results', $survey) }}" class="nav-link2">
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
                    <div class="survey-card">
                        @if(request()->has('my'))
                            <h3>У вас пока нет созданных опросов</h3>
                            <p style="color: var(--text-secondary);">Нажмите «Конструктор» в шапке сайта, чтобы начать.</p>
                        @else
                            <h3>Опросов не найдено</h3>
                            <p style="color: var(--text-secondary);">Попробуйте изменить фильтры поиска.</p>
                        @endif
                    </div>
                @endforelse
            </div>

            @include('partials.pagination', ['items' => $surveys])
        </main>

        <aside>
            @include('partials.top-users', ['topUsers' => $topUsers])
        </aside>
    </div>
</x-app-layout>
