<header class="glass-navbar">
    <a href="{{ route('main_page') }}" class="nav-brand">
        <svg width="38" height="38" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
            <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
            <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
        </svg>
        <span>SurveyHub</span>
    </a>

    <nav class="nav-links">
        <a href="{{ route('main_page') }}" class="nav-item {{ request()->routeIs('main_page') ? 'active' : '' }}">
            Главная
        </a>
        <a href="{{ route('surveys.index') }}" class="nav-item {{ request()->routeIs('surveys.index') && !request()->has('my') ? 'active' : '' }}">
            Каталог опросов
        </a>
        @auth
            <a href="{{ route('surveys.index', ['my' => 1]) }}" class="nav-item {{ request()->routeIs('surveys.index') && request()->has('my') ? 'active' : '' }}">
                Мои опросы
            </a>
            <a href="{{ route('surveys.create') }}" class="nav-item {{ request()->routeIs('surveys.create') ? 'active' : '' }}">
                Конструктор
            </a>
            @if(Auth::user()->is_admin)
                <a href="{{ route('admin.surveys') }}" class="nav-item {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                    Админ-панель
                </a>
            @endif
        @endauth
    </nav>

    <div class="nav-right">
        <!-- Переключатель светлой / темной темы -->
        <button type="button"
                class="theme-toggle-btn"
                onclick="toggleTheme()"
                title="Переключить тему"
                aria-label="Переключить тему">
            <!-- Иконка Солнца (показывается в темной теме) -->
            <svg class="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="4"/>
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
            </svg>
            <!-- Иконка Луны (показывается в светлой теме) -->
            <svg class="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
            </svg>
        </button>

        @auth
            @php
                $cleanName = trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', Auth::user()->name)) ?: 'U';
                $words = preg_split('/\s+/u', $cleanName);
                $initials = count($words) >= 2
                    ? mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
                    : mb_strtoupper(mb_substr($words[0], 0, 2));
                $svgAvatar = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="50" fill="#966EBD"/><text x="50" y="53" font-family="Arial, sans-serif" font-size="40" font-weight="bold" fill="#ffffff" text-anchor="middle" dominant-baseline="central">' . $initials . '</text></svg>');

                $navAvatar = Auth::user()->avatar_path
                    ? asset('storage/' . Auth::user()->avatar_path)
                    : $svgAvatar;
            @endphp
            <a href="{{ route('user.profile', Auth::user()) }}" class="user-pill" title="Публичный профиль">
                <img src="{{ $navAvatar }}" alt="{{ Auth::user()->name }}">
                <span style="color: {{ Auth::user()->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                    {{ Auth::user()->name }}
                </span>
            </a>
            <a href="{{ route('profile.edit') }}" class="nav-link2" style="padding: 8px 14px;" title="Настройки аккаунта">
                ⚙️
            </a>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="nav-link2" style="padding: 8px 14px;">Выйти</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="nav-link2">Войти</a>
            <a href="{{ route('register') }}" class="nav-link1">Регистрация</a>
        @endguest
    </div>
</header>
