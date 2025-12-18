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
        offset: 30,
        delay: 0,
        duration: 350,
        once: true,
        anchorPlacement: 'top-bottom',
    });
</script>
