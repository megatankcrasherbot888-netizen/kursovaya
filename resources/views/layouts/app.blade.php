<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Бланк — платформа онлайн-опросов и аналитики</title>

    <script>
        (function () {
            const savedTheme = localStorage.getItem('blank_theme') || localStorage.getItem('surveyhub_theme');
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

<div id="share-survey-modal" class="share-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="share-modal-title">
    <div class="share-modal-card" role="document">
        <div class="share-modal-header">
            <div class="share-modal-title-wrap">
                <h3 id="share-modal-title">Поделиться опросом</h3>
                <p id="share-modal-survey-name" class="share-modal-subtitle"></p>
            </div>
            <button type="button" class="share-modal-close" id="share-modal-close-btn" aria-label="Закрыть">&times;</button>
        </div>

        <div class="share-modal-section">
            <label for="share-survey-url-input" class="share-modal-label">Прямая ссылка</label>
            <div class="share-link-row">
                <input type="text" id="share-survey-url-input" class="admin-input" readonly>
                <button type="button" class="nav-link1" id="share-copy-btn">Копировать</button>
            </div>
        </div>

        <div class="share-modal-qr-section">
            <div class="share-qr-box">
                <canvas id="share-qr-canvas" width="200" height="200"></canvas>
            </div>
            <button type="button" class="nav-link2 btn-sm" id="share-download-qr-btn">
                <svg class="ui-icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                Скачать QR (PNG)
            </button>
        </div>

        <div class="share-modal-section">
            <span class="share-modal-label">Соцсети и мессенджеры</span>
            <div class="share-social-grid">
                <a id="share-tg-link" href="#" target="_blank" rel="noopener noreferrer" class="nav-link2 share-social-btn">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                    <span>Telegram</span>
                </a>
                <a id="share-vk-link" href="#" target="_blank" rel="noopener noreferrer" class="nav-link2 share-social-btn">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7c.5 5 3.5 9.5 8.5 10h1v-3.5c2 .2 3.5 1.8 4.2 3.5H21c-.8-2.8-2.8-4.5-4.4-5.3 1.5-.9 3.2-2.6 3.8-4.7h-3.6c-.8 1.9-2.2 3.6-4.3 4V7H8.8l.4 1.2V12c-1.8-.3-3.1-2.5-3.6-5H3Z"/></svg>
                    <span>VK</span>
                </a>
                <a id="share-wa-link" href="#" target="_blank" rel="noopener noreferrer" class="nav-link2 share-social-btn">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>
                    <span>WhatsApp</span>
                </a>
            </div>
        </div>
    </div>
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
        localStorage.setItem('blank_theme', nextTheme);
        window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: nextTheme } }));
    };
</script>
</body>
</html>
