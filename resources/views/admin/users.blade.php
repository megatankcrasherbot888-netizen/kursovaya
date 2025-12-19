<x-app-layout>
    <div class="admin-container">
        <h1>Панель администратора</h1>

        @if (session('success'))
            <div style="background: #d4edda; color: #155724; padding: 1rem; margin-bottom: 15px; border-radius: 13px;">
                {{ session('success') }}
            </div>
        @endif

        <div class="admin-nav">
            <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                Опросы
            </a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                Пользователи
            </a>
        </div>

        <h3>Управление пользователями</h3>

        <form method="GET" action="{{ route('admin.users') }}">
            <input type="text" name="search" placeholder="Поиск по имени" value="{{ request('search') }}" class="admin-input">
            <button type="submit" class="nav-link1">Поиск</button>
            @if(request('search'))
                <a href="{{ route('admin.users') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <table class="admin-table">
            <thead>
            <tr>
                <th>Имя</th>
                <th>Email</th>
                <th>Опросов</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td><a href="{{ route('user.profile', $user) }}"
                           style="text-decoration: none; font-weight: bold; color: {{ $user->is_admin ? '#966EBD' : 'black' }};">
                            {{ $user->name }}
                        </a></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->surveys_count }}</td>
                    <td>
                        @if($user->is_banned)
                            <span style="color: #966EBD; font-weight: bold;">Забанен</span>
                        @else
                            <span>Активен</span>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('admin.user.toggle_ban', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="nav-link1 {{ $user->is_banned ? 'nav-link2' : 'nav-link1' }}">
                                {{ $user->is_banned ? 'Разблокировать' : 'Заблокировать' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $users->links() }}
    </div>
</x-app-layout>
