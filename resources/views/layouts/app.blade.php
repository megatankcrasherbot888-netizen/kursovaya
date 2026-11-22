<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'SurveyHub') }}</title>

    <script>
        (function () {
            const savedTheme = localStorage.getItem('surveyhub_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>

    @vite(['resources/js/app.js'])
    <link rel="icon" href="{{ asset('icon.png') }}">
</head>
<body>
<div class="wrapper">
    @include('layouts.navigation')

    <main>
        {{ $slot }}
    </main>

    @include('layouts.footer')
</div>

<script>
    window.toggleTheme = function () {
        const html = document.documentElement;
        const nextTheme = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';

        if (nextTheme === 'dark') {
            html.setAttribute('data-theme', 'dark');
        } else {
            html.removeAttribute('data-theme');
        }
        localStorage.setItem('surveyhub_theme', nextTheme);
        window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: nextTheme } }));
    };
</script>
</body>
</html>
