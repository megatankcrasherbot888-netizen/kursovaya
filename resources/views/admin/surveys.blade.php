<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge badge-purple">Администрирование</span>
                <h1>Управление опросами</h1>
            </div>

            <div class="admin-nav">
                <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                    Опросы
                </a>
                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    Пользователи
                </a>
                <a href="{{ route('admin.finance') }}" class="{{ request()->routeIs('admin.finance') ? 'active' : '' }}">
                    Финансы
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="status-message">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.surveys') }}" class="admin-search-form">
            <input type="text"
                   name="search"
                   placeholder="Поиск по названию опроса..."
                   value="{{ request('search') }}"
                   class="admin-input">
            <button type="submit" class="nav-link1">Найти</button>
            @if(request('search'))
                <a href="{{ route('admin.surveys') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Название</th>
                    <th>Автор</th>
                    <th>Создан</th>
                    <th>Статус</th>
                    <th style="text-align: right;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse($surveys as $survey)
                    <tr>
                        <td style="font-weight: 500;">
                            <div class="survey-title-row">
                                <span>{{ $survey->title }}</span>
                                @if($survey->isBranched())
                                    <span class="badge badge-purple">С ветвлением</span>
                                @endif
                            </div>
                        </td>
                        <td class="cell-nowrap">
                            @php
                                $sAuthorIsAdmin = (bool) $survey->user->is_admin;
                                $sAuthorIsPro = !$sAuthorIsAdmin && $survey->user->hasPro();
                            @endphp
                            <a href="{{ route('admin.users', ['search' => $survey->user->name]) }}"
                               class="author-link {{ $sAuthorIsAdmin ? 'user-name-admin is-admin' : ($sAuthorIsPro ? 'user-name-pro is-pro' : '') }}">
                                {{ $survey->user->name }}
                            </a>
                        </td>
                        <td class="text-secondary cell-nowrap">
                            {{ $survey->created_at->format('d.m.Y H:i') }}
                        </td>
                        <td class="cell-nowrap">
                            @if($survey->is_blocked)
                                <span class="badge-blocked">Заблокирован</span>
                            @else
                                <span class="badge-success">Активен</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <div class="admin-actions-row">
                                <a href="{{ route('surveys.results', ['survey' => $survey->id, 'from' => 'admin']) }}" class="nav-link2 btn-sm">
                                    Результаты
                                </a>

                                <div class="admin-icon-group">
                                    <a href="{{ route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from' => 'admin']) }}"
                                       class="admin-icon-btn"
                                       data-tooltip="Предпросмотр"
                                       aria-label="Предпросмотр">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </a>

                                    <a href="{{ route('surveys.create', ['edit' => $survey->id, 'from' => 'admin']) }}"
                                       class="admin-icon-btn"
                                       data-tooltip="Редактировать"
                                       aria-label="Редактировать">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                        </svg>
                                    </a>

                                    <form action="{{ route('admin.survey.toggle_block', $survey) }}" method="POST">
                                        @csrf
                                        @if($survey->is_blocked)
                                            <button type="submit"
                                                    class="admin-icon-btn is-success-accent"
                                                    data-tooltip="Разблокировать"
                                                    aria-label="Разблокировать">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                                    <path d="M7 11V7a5 5 0 0 1 9.9-1"/>
                                                </svg>
                                            </button>
                                        @else
                                            <button type="submit"
                                                    class="admin-icon-btn is-warning-hover"
                                                    data-tooltip="Заблокировать"
                                                    aria-label="Заблокировать">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </form>

                                    <form action="{{ route('admin.survey.destroy', $survey) }}" method="POST"
                                          onsubmit="return confirm('Вы уверены? Удаление необратимо.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="admin-icon-btn is-danger"
                                                data-tooltip="Удалить"
                                                aria-label="Удалить">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 32px;" class="text-muted">
                            Опросы не найдены
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['items' => $surveys])
    </div>
</x-app-layout>
