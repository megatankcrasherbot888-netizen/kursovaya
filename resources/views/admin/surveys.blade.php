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
    </style>

    <div class="admin-container">
        <h1>Панель администратора</h1>

        @if (session('success'))
            <div style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border-radius: 4px;">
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

        {{-- Контент страницы --}}
        <h2>Управление опросами</h2>

        <form method="GET" action="{{ route('admin.surveys') }}" style="margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Поиск по имени" value="{{ request('search') }}" style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 300px;">
            <button type="submit" class="action-btn btn-blue">Поиск</button>
            @if(request('search'))
                <a href="{{ route('admin.surveys') }}" class="action-btn" style="background: #ccc; color: #333;">Сбросить</a>
            @endif
        </form>

        <table class="admin-table">
            <thead>
            <tr>
                <th>Название</th>
                <th>Автор</th>
                <th>Создан</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($surveys as $survey)
                <tr>
                    <td>{{ $survey->title }}</td>
                    <td><a href="{{ route('admin.users', ['search' => $survey->user->name]) }}" style="color: #007bff;">{{ $survey->user->name }}</a></td>
                    <td>{{ $survey->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @if($survey->is_blocked)
                            <span style="color: red; font-weight: bold;">Заблокирован</span>
                        @else
                            <span style="color: green;">Активен</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('surveys.show', $survey->id) }}" class="action-btn btn-blue" target="_blank">Просмотр</a>
                        <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="action-btn" style="background: #ffc107; color: #333;">Редактировать</a>
                        <form action="{{ route('admin.survey.toggle_block', $survey) }}" method="POST" style="display:inline;">
                            @csrf
                            <button type="submit" class="action-btn {{ $survey->is_blocked ? 'btn-green' : 'btn-red' }}">
                                {{ $survey->is_blocked ? 'Разблокировать' : 'Заблокировать' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.survey.destroy', $survey) }}" method="POST" style="display:inline;" onsubmit="return confirm('Вы уверены? Удаление необратимо.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="action-btn btn-red">Удалить</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $surveys->links() }}
    </div>
</x-app-layout>
