<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'SurveyHub') }}</title>

    <!-- Мгновенная установка темы до рендера страницы (без мигания) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('surveyhub_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>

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

<script>
    AOS.init({
        offset: 20,
        delay: 0,
        duration: 280,
        easing: 'ease-out-cubic',
        once: true,
        anchorPlacement: 'top-bottom',
    });

    // Переключение темной / светлой темы
    window.toggleTheme = function () {
        const html = document.documentElement;
        const isDark = html.getAttribute('data-theme') === 'dark';
        const nextTheme = isDark ? 'light' : 'dark';

        if (nextTheme === 'dark') {
            html.setAttribute('data-theme', 'dark');
        } else {
            html.removeAttribute('data-theme');
        }
        localStorage.setItem('surveyhub_theme', nextTheme);
    };

    // Локальный генератор SVG-аватарок по первым буквам имени (работает на любых телефонах без внешних API)
    window.makeInitialsAvatar = function (rawName) {
        const clean = (rawName || 'П')
            .replace(/[^\p{L}\p{N}\s]/gu, '')
            .trim();
        const parts = clean ? clean.split(/\s+/) : ['П'];
        const initials = parts.length >= 2
            ? (parts[0][0] + parts[1][0]).toUpperCase()
            : (parts[0].slice(0, 2) || 'П').toUpperCase();

        const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">
            <defs>
                <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#966EBD"/>
                    <stop offset="100%" stop-color="#7B4FA6"/>
                </linearGradient>
            </defs>
            <rect width="100" height="100" rx="50" fill="url(#g)"/>
            <text x="50" y="53" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="40" font-weight="800" fill="#FFFFFF" text-anchor="middle" dominant-baseline="central">${initials}</text>
        </svg>`;

        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    };

    function resolveUserNameFromImg(img) {
        try {
            if (img.src && img.src.includes('ui-avatars.com')) {
                const url = new URL(img.src);
                const nameParam = url.searchParams.get('name');
                if (nameParam) return decodeURIComponent(nameParam);
            }
        } catch (e) {}

        const row = img.closest('.user-row, .user-pill, .profile-stat-card');
        if (row) {
            const nameEl = row.querySelector('.name, span, h2');
            if (nameEl && nameEl.textContent.trim()) {
                return nameEl.textContent.trim();
            }
        }
        return img.getAttribute('alt') || 'U';
    }

    function applyLocalAvatars() {
        document.querySelectorAll('img').forEach(img => {
            if (img.src && img.src.includes('ui-avatars.com')) {
                img.src = window.makeInitialsAvatar(resolveUserNameFromImg(img));
            }
            img.addEventListener('error', function onErr() {
                img.removeEventListener('error', onErr);
                img.src = window.makeInitialsAvatar(resolveUserNameFromImg(img));
            });
            if (img.complete && img.naturalWidth === 0 && (img.classList.contains('user-avatar') || img.closest('.user-pill, .profile-stat-card'))) {
                img.src = window.makeInitialsAvatar(resolveUserNameFromImg(img));
            }
        });
    }

    document.addEventListener('DOMContentLoaded', applyLocalAvatars);
</script>
</body>
</html>
