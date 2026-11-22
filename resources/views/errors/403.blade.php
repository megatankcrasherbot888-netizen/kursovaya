<x-app-layout>
    <div class="error-page">
        <div class="error-container">
            <h1>403</h1>
            <h3>Доступ запрещен</h3>

            <p>
                {{ $exception->getMessage() ?: 'У вас нет прав для доступа к этой странице.' }}
            </p>

            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
</x-app-layout>
