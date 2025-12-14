<x-app-layout>
    <style>
        .admin-container { padding: 20px; max-width: 1200px; margin: 0 auto; }
        .admin-nav { display: flex; border-bottom: 2px solid #ddd; margin-bottom: 20px; }
        .admin-nav a { padding: 10px 15px; text-decoration: none; color: #555; font-weight: bold; }
        .admin-nav a.active { border-bottom: 3px solid #007bff; color: #007bff; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .admin-table th, .admin-table td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 0.9em; }
        .admin-table th { background-color: #f2f2f2; }
        .action-btn { padding: 5px 10px; margin-right: 5px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.8em; }
        .btn-red { background: #dc3545; color: white; }
        .btn-green { background: #28a745; color: white; }
        .btn-blue { background: #007bff; color: white; }
        form { display: inline; }
    </style>

    <div class="admin-container">
        <h1>Панель администратора</h1>

        {{-- Сообщения успеха --}}
        @if (session('success'))
            <div style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border-radius: 4px;">
                {{ session('success') }}
            </div>
        @endif

        {{-- Навигация --}}
        <div class="admin-nav">
            <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                Опросы
            </a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                Пользователи
            </a>
        </div>

        {{-- Контент страницы --}}
        <h2>Управление пользователями</h2>

        <form method="GET" action="{{ route('admin.users') }}" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Поиск по имени" value="{{ request('search') }}" style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 300px;">
            <button type="submit" class="action-btn btn-blue">Поиск</button>
            @if(request('search'))
                <a href="{{ route('admin.users') }}" class="action-btn" style="background: #ccc; color: #333;">Сбросить</a>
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
                           style="text-decoration: none; font-weight: bold; color: {{ $user->is_admin ? '#8a2be2' : '#333' }};">
                            {{ $user->name }}
                        </a></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->surveys_count }}</td>
                    <td>
                        @if($user->is_banned)
                            <span style="color: red; font-weight: bold;">Забанен</span>
                        @else
                            <span style="color: green;">Активен</span>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('admin.user.toggle_ban', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="action-btn {{ $user->is_banned ? 'btn-green' : 'btn-red' }}">
                                {{ $user->is_banned ? 'Разбанить' : 'Забанить' }}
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
