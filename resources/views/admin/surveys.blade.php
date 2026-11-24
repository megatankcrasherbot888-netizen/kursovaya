<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge" style="margin-bottom: 6px;">Администрирование</span>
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
                        <td style="font-weight: 600;">
                            {{ $survey->title }}
                            @if($survey->isBranched())
                                <span class="badge badge-purple" style="font-size: 0.75rem; vertical-align: middle; margin-left: 6px;">С ветвлением</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.users', ['search' => $survey->user->name]) }}"
                               style="font-weight: 700; color: {{ $survey->user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                                {{ $survey->user->name }}
                            </a>
                        </td>
                        <td style="color: var(--text-secondary); font-size: 0.9rem; white-space: nowrap;">
                            {{ $survey->created_at->format('d.m.Y H:i') }}
                        </td>
                        <td>
                            @if($survey->is_blocked)
                                <span class="badge-blocked">Заблокирован</span>
                            @else
                                <span class="badge-success">Активен</span>
                            @endif
                        </td>
                        <td>
                            <div class="admin-actions-cell">
                                <a href="{{ route('surveys.show', ['survey' => $survey->id, 'preview' => 1, 'from' => 'admin']) }}" class="nav-link2">
                                    Предпросмотр
                                </a>
                                <a href="{{ route('surveys.results', ['survey' => $survey->id, 'from' => 'admin']) }}" class="nav-link2">
                                    Результаты
                                </a>
                                <a href="{{ route('surveys.create', ['edit' => $survey->id, 'from' => 'admin']) }}" class="nav-link1">
                                    Редактировать
                                </a>
                                <form action="{{ route('admin.survey.toggle_block', $survey) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="{{ $survey->is_blocked ? 'nav-link2' : 'nav-link1' }}">
                                        {{ $survey->is_blocked ? 'Разблокировать' : 'Заблокировать' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.survey.destroy', $survey) }}" method="POST"
                                      onsubmit="return confirm('Вы уверены? Удаление необратимо.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-glass">Удалить</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 36px; color: var(--text-muted); font-weight: 600;">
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
