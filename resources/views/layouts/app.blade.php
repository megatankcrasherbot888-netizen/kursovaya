<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/js/app.js'])
    <link rel="icon" href="{{ asset('icon.png') }}">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>
<body>
<div class="wrapper">

    @include('layouts.navigation')

    <main>
        {{ $slot }}
    </main>

    @include('layouts.footer')

</div>
</body>
</html>
<script>
    AOS.init({
        // Настройки зоны срабатывания
        offset: 30,      // По умолчанию 120. Чем больше число, тем позже появится элемент.
                          // Если поставить 0 или отрицательное значение, он появится сразу.

        delay: 0,         // Задержка перед анимацией
        duration: 800,    // Длительность анимации
        easing: 'ease',   // Тип анимации

        // Самое важное для вашего вопроса:
        once: false,       // true — анимация проигрывается один раз и элемент остается.
                          // false — анимация проигрывается каждый раз при скролле вверх/вниз.

        anchorPlacement: 'top-bottom', // Определяет, какая часть элемента должна пересечь экран
    });
</script>
