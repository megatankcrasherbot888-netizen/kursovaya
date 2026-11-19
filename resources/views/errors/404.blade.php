<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Страница не найдена</title>
    @vite(['resources/js/app.js'])
</head>
<body>
<div class="wrapper">
    @include('layouts.navigation')
    <div class="error-page">
        <div class="error-container">
            <h1>404</h1>
            <h3>Страница не найдена</h3>
            <a href="{{ url('/') }}" class="nav-link1">Вернуться на главную</a>
        </div>
    </div>
    @include('layouts.footer')
</div>
</body>
</html>
