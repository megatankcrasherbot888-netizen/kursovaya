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
            <a href="{{ route('billing.index') }}" class="nav-item {{ request()->routeIs('billing.*') ? 'active' : '' }}">
                Подписка и доход
            </a>
            @if(Auth::user()->is_admin)
                <a href="{{ route('admin.surveys') }}" class="nav-item {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                    Админ-панель
                </a>
            @endif
        @endauth
    </nav>

    <div class="nav-right">
        <button type="button"
                class="theme-toggle-btn"
                onclick="toggleTheme()"
                title="Переключить тему"
                aria-label="Переключить тему">
            <svg class="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="4"/>
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
            </svg>
            <svg class="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
            </svg>
        </button>

        @auth
            <a href="{{ route('user.profile', Auth::user()) }}" class="user-pill" title="Публичный профиль">
                <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                <span style="color: {{ Auth::user()->is_admin ? '#966EBD' : 'var(--text-primary)' }};">
                    {{ Auth::user()->name }}
                </span>
                @if(Auth::user()->hasPro() && !Auth::user()->is_admin)
                    <span class="badge-pro">PRO</span>
                @endif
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
        @endauth
    </div>
</header>
