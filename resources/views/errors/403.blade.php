<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Доступ запрещен</title>
    @vite(['resources/js/app.js'])
</head>

<body>

<div class="wrapper">

    @include('layouts.navigation')
    <div class="error-page">
        <div class="error-container" data-aos="zoom-in">
            <h1>403</h1>
            <h3>Доступ запрещен</h3>

            <p>
                {{ $exception->getMessage() ?: 'У вас нет прав для доступа к этой странице.' }}
            </p>

            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
    @include('layouts.footer')
</div>

</body>
</html>
