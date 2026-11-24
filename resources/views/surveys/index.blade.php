<x-app-layout>
    @if(session('link'))
        <div class="status-message link-created-banner" style="margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div>
                <strong>Опрос по ссылке создан!</strong>
                <div style="font-size: 0.88rem; opacity: 0.9; margin-top: 2px;">Скопируйте ссылку для отправки респондентам:</div>
            </div>
            <div style="display: flex; gap: 8px; align-items: center; flex: 1; max-width: 520px;">
                <input type="text" readonly value="{{ session('link') }}" class="admin-input" style="flex: 1; font-size: 0.88rem;" id="created-survey-link">
                <button type="button" class="nav-link1" onclick="window.copyTextToClipboard('{{ session('link') }}').then(ok => ok && window.showToast('Ссылка на опрос скопирована в буфер обмена!', 'success'))" style="white-space: nowrap;">
                    Скопировать ссылку
                </button>
            </div>
        </div>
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

            <div class="surveys-list">
                @forelse($surveys as $survey)
                    @php
                        $isCompleted = in_array($survey->id, $completedSurveyIds ?? []);
                    @endphp

                    <div class="survey-card">
                        <div class="survey-header">
                            <div>
                                <h3>
                                    @if(!request()->has('my') && $isCompleted && !Auth::check())
                                        <span>{{ $survey->title }}</span>
                                    @else
                                        <a href="{{ request()->has('my') ? route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from' => 'my']) : route('surveys.show', $survey) }}">
                                            {{ $survey->title }}
                                        </a>
                                    @endif
                                    @if($survey->isBranched())
                                        <span class="badge badge-purple" style="font-size: 0.75rem; vertical-align: middle; margin-left: 6px;">С ветвлением</span>
                                    @endif
                                </h3>

                                @if(request()->has('my'))
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                                        @if($survey->is_blocked)
                                            <span class="badge-blocked">Заблокирован</span>
                                        @endif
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
                                    <a href="{{ route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from' => 'my']) }}" class="nav-link2">
                                        Предпросмотр
                                    </a>

                                    <a href="{{ route('surveys.results', ['survey' => $survey->id] + (request('my') ? ['my' => 1] : []) + (request('from_profile') ? ['from_profile' => 1] : [])) }}" class="nav-link1">
                                        Результаты
                                    </a>

                                    <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link2">
                                        Редактировать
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
                                    @if($isCompleted && !Auth::check())
                                        <span class="nav-link2" style="opacity: 0.65; cursor: default;">Пройдено</span>
                                    @else
                                        <a href="{{ route('surveys.show', $survey) }}"
                                           class="nav-link1"
                                           @if($isCompleted) style="background: var(--surface-elevated); color: var(--text-primary) !important;" @endif>
                                            {{ $isCompleted ? 'Пройдено' : 'Пройти' }}
                                        </a>
                                    @endif

                                    <a href="{{ route('surveys.results', $survey) }}" class="nav-link2">
                                        Результаты
                                    </a>
                                @endif
                            </div>

                            <span class="survey-date">
                                {{ ($survey->start_date ?? $survey->created_at)->locale('ru')->isoFormat('D MMMM YYYY') }}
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
