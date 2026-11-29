<x-app-layout>
    <div class="page-shell-wide">
        @if(session('link'))
            <div class="status-message link-created-banner">
                <div>
                    <strong>Опрос по ссылке создан!</strong>
                    <div class="text-secondary">Скопируйте ссылку для отправки респондентам:</div>
                </div>
                <div class="link-created-actions">
                    <input type="text" readonly value="{{ session('link') }}" class="admin-input" id="created-survey-link">
                    <button type="button" class="nav-link1" onclick="window.copyTextToClipboard('{{ session('link') }}').then(ok => ok && window.showToast('Ссылка на опрос скопирована в буфер обмена!', 'success'))">
                        Скопировать ссылку
                    </button>
                    <button type="button"
                            class="nav-link2 js-open-share"
                            data-share-url="{{ session('link') }}"
                            data-share-title="{{ session('link_title', 'Опрос SurveyHub') }}"
                            data-share-id="{{ session('link_id', '') }}">
                        QR-код и поделиться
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

                    <input type="text" name="search" class="search-input" placeholder="Поиск по названию..."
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
                    <div class="status-message" style="margin-bottom: 16px;">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('warning'))
                    <div class="warning-message" style="margin-bottom: 16px;">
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
                                    <div class="survey-title-row">
                                        <h3>
                                            @if(!request()->has('my') && $isCompleted && !Auth::check())
                                                <span>{{ $survey->title }}</span>
                                            @else
                                                <a href="{{ request()->has('my') ? route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from' => 'my']) : route('surveys.show', $survey) }}">
                                                    {{ $survey->title }}
                                                </a>
                                            @endif
                                        </h3>
                                        @if($survey->isBranched())
                                            <span class="badge badge-purple">С ветвлением</span>
                                        @endif
                                    </div>

                                    @if(request()->has('my'))
                                        <div class="survey-badges-row">
                                            @if($survey->is_blocked)
                                                <span class="badge-blocked">Заблокирован</span>
                                            @endif
                                            @if($survey->access_type === 'public')
                                                <span class="badge">Публичный</span>
                                            @elseif($survey->access_type === 'registered')
                                                <span class="badge">Для зарегистрированных</span>
                                            @else
                                                <button type="button" class="badge badge-btn js-get-link" data-id="{{ $survey->id }}">
                                                    По ссылке (получить ссылку)
                                                </button>
                                            @endif

                                            @if($survey->is_infinite)
                                                <span class="badge badge-purple">Бессрочный</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="survey-actions">
                                <div class="survey-actions-left">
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
                                        @if($isCompleted && !Auth::check())
                                            <span class="nav-link2 is-completed">Пройдено</span>
                                        @else
                                            <a href="{{ route('surveys.show', $survey) }}"
                                               class="{{ $isCompleted ? 'nav-link2 is-completed' : 'nav-link1' }}">
                                                {{ $isCompleted ? 'Пройдено' : 'Пройти' }}
                                            </a>
                                        @endif

                                        <a href="{{ route('surveys.results', $survey) }}" class="nav-link2">
                                            Результаты
                                        </a>

                                        <button type="button"
                                                class="nav-link2 js-open-share"
                                                data-share-url="{{ route('surveys.show', $survey) }}"
                                                data-share-title="{{ $survey->title }}"
                                                data-share-id="{{ $survey->id }}">
                                            <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
                                            Поделиться
                                        </button>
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
                                <p class="text-secondary" style="margin-top: 6px;">Нажмите «Конструктор» в шапке сайта, чтобы начать.</p>
                            @else
                                <h3>Опросов не найдено</h3>
                                <p class="text-secondary" style="margin-top: 6px;">Попробуйте изменить фильтры поиска.</p>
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
    </div>
</x-app-layout>
