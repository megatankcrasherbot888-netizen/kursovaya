<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge" style="margin-bottom: 6px;">Администрирование</span>
                <h1>Управление пользователями</h1>
            </div>

            <div class="admin-nav">
                <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                    Опросы
                </a>
                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    Пользователи
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="survey-card" style="padding: 16px 22px; border-color: var(--brand-purple); background: rgba(150, 110, 189, 0.16); color: var(--brand-purple-deep); font-weight: 600;">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.users') }}" class="admin-search-form">
            <input type="text"
                   name="search"
                   placeholder="Поиск пользователя по имени..."
                   value="{{ request('search') }}"
                   class="admin-input">
            <button type="submit" class="nav-link1">Найти</button>
            @if(request('search'))
                <a href="{{ route('admin.users') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Создано опросов</th>
                    <th>Статус</th>
                    <th style="text-align: right;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <a href="{{ route('user.profile', $user) }}"
                               style="font-weight: 700; color: {{ $user->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                                {{ $user->name }}
                            </a>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $user->email }}</td>
                        <td>
                            <span class="badge badge-purple">{{ $user->surveys_count }}</span>
                        </td>
                        <td>
                            @if($user->is_banned)
                                <span class="badge-blocked">Забанен</span>
                            @else
                                <span class="badge-success">Активен</span>
                            @endif
                        </td>
                        <td>
                            <div class="admin-actions-cell">
                                <a href="{{ route('user.profile', $user) }}" class="nav-link2">
                                    Профиль
                                </a>
                                <form action="{{ route('admin.user.toggle_ban', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="{{ $user->is_banned ? 'nav-link2' : 'btn-danger-glass' }}">
                                        {{ $user->is_banned ? 'Разблокировать' : 'Заблокировать' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 36px; color: var(--text-muted); font-weight: 600;">
                            Пользователи не найдены
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrapper">
            {{ $users->links() }}
        </div>
    </div>
</x-app-layout>
