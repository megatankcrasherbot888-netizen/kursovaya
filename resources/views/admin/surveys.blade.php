<x-app-layout>
    <div class="admin-container">
        <h1>Панель администратора</h1>

        @if (session('success'))
            <div style="background: #e5c9ff; color: #8855b0; padding: 1rem; margin-bottom: 1rem; border-radius: 13px;">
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

        <h2>Управление опросами</h2>

        <form method="GET" action="{{ route('admin.surveys') }}">
            <input type="text" name="search" placeholder="Поиск по имени" value="{{ request('search') }}" class="admin-input">
            <button type="submit" class="nav-link1">Поиск</button>
            @if(request('search'))
                <a href="{{ route('admin.surveys') }}" class="nav-link2">Сбросить</a>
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
                    <td><a href="{{ route('admin.users', ['search' => $survey->user->name]) }}" style="font-weight: bold">{{ $survey->user->name }}</a></td>
                    <td>{{ $survey->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @if($survey->is_blocked)
                            <span style="color: #966EBD; font-weight: bold;">Заблокирован</span>
                        @else
                            <span>Активен</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('surveys.show', $survey->id) }}" class="nav-link2" target="_blank">Просмотр</a>
                        <a href="{{ route('surveys.create', ['edit' => $survey->id]) }}" class="nav-link1">Редактировать</a>
                        <form action="{{ route('admin.survey.toggle_block', $survey) }}" method="POST">
                            @csrf
                            <button type="submit" class="nav-link1 {{ $survey->is_blocked ? 'nav-link2' : 'nav-link1' }}">
                                {{ $survey->is_blocked ? 'Разблокировать' : 'Заблокировать' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.survey.destroy', $survey) }}" method="POST" onsubmit="return confirm('Вы уверены? Удаление необратимо.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="nav-link1">Удалить</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        {{ $surveys->links() }}
    </div>
</x-app-layout>
