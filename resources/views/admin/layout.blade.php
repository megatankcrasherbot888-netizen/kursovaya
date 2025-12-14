{{----}}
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
                Создатели опросов
            </a>
        </div>

        {{-- Сюда подставляется содержимое страницы --}}
        {{ $slot }}
    </div>
</x-app-layout>

