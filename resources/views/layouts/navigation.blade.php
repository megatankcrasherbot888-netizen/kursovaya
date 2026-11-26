<div class="navbar-shell"
     x-data="{ mobileMenuOpen: false }"
     @keydown.escape.window="mobileMenuOpen = false"
     x-effect="document.body.classList.toggle('mobile-nav-open', mobileMenuOpen)">
    <header class="glass-navbar">
        <a href="{{ route('main_page') }}" class="nav-brand" @click="mobileMenuOpen = false">
            <svg viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
            </svg>
            <span>SurveyHub</span>
        </a>

        <nav class="nav-links" aria-label="Основная навигация">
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
                <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                </svg>
                <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                </svg>
            </button>

            @auth
                <a href="{{ route('user.profile', Auth::user()) }}" class="user-pill" title="Публичный профиль">
                    <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                    <span class="{{ Auth::user()->is_admin ? 'text-brand' : '' }}">
                        {{ Auth::user()->name }}
                    </span>
                    @if(Auth::user()->hasPro() && !Auth::user()->is_admin)
                        <span class="badge-pro">PRO</span>
                    @endif
                </a>
                <a href="{{ route('profile.edit') }}" class="nav-icon-btn" title="Настройки аккаунта" aria-label="Настройки аккаунта">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link2">Выйти</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-link2">Войти</a>
                <a href="{{ route('register') }}" class="nav-link1">Регистрация</a>
            @endauth
        </div>

        <div class="nav-mobile-actions">
            <button type="button"
                    class="theme-toggle-btn"
                    onclick="toggleTheme()"
                    title="Переключить тему"
                    aria-label="Переключить тему">
                <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                </svg>
                <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                </svg>
            </button>

            <button type="button"
                    class="nav-burger-btn"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-label="Открыть меню">
                <svg x-show="!mobileMenuOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="4" x2="20" y1="6" y2="6"/>
                    <line x1="4" x2="20" y1="12" y2="12"/>
                    <line x1="4" x2="20" y1="18" y2="18"/>
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </button>
        </div>
    </header>

    <div class="mobile-nav-backdrop"
         x-show="mobileMenuOpen"
         x-cloak
         @click="mobileMenuOpen = false"
         x-transition.opacity.duration.180ms></div>

    <div class="mobile-nav-drawer"
         x-show="mobileMenuOpen"
         x-cloak
         x-transition:enter="mobile-drawer-enter"
         x-transition:enter-start="mobile-drawer-enter-start"
         x-transition:enter-end="mobile-drawer-enter-end"
         x-transition:leave="mobile-drawer-leave"
         x-transition:leave-start="mobile-drawer-leave-start"
         x-transition:leave-end="mobile-drawer-leave-end"
         role="dialog"
         aria-label="Мобильная навигация">
        @auth
            <div class="mobile-user-card">
                <a href="{{ route('user.profile', Auth::user()) }}" class="mobile-user-link" @click="mobileMenuOpen = false">
                    <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                    <div class="mobile-user-meta">
                        <span class="mobile-user-name {{ Auth::user()->is_admin ? 'text-brand' : '' }}">
                            {{ Auth::user()->name }}
                        </span>
                        @if(Auth::user()->is_admin)
                            <span class="badge badge-purple">Админ</span>
                        @elseif(Auth::user()->hasPro())
                            <span class="badge-pro">PRO</span>
                        @endif
                    </div>
                </a>
                <a href="{{ route('profile.edit') }}" class="nav-icon-btn" @click="mobileMenuOpen = false" title="Настройки аккаунта" aria-label="Настройки аккаунта">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </a>
            </div>

            <nav class="mobile-nav-links" aria-label="Мобильное меню">
                <a href="{{ route('main_page') }}" class="mobile-nav-link {{ request()->routeIs('main_page') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Главная
                </a>
                <a href="{{ route('surveys.index') }}" class="mobile-nav-link {{ request()->routeIs('surveys.index') && !request()->has('my') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Каталог опросов
                </a>
                <a href="{{ route('surveys.index', ['my' => 1]) }}" class="mobile-nav-link {{ request()->routeIs('surveys.index') && request()->has('my') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Мои опросы
                </a>
                <a href="{{ route('surveys.create') }}" class="mobile-nav-link {{ request()->routeIs('surveys.create') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Конструктор
                </a>
                <a href="{{ route('billing.index') }}" class="mobile-nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Подписка и доход
                </a>
                @if(Auth::user()->is_admin)
                    <a href="{{ route('admin.surveys') }}" class="mobile-nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                        Админ-панель
                    </a>
                @endif
            </nav>

            <div class="mobile-nav-divider"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link2 btn-full mobile-logout-btn">Выйти</button>
            </form>
        @else
            <nav class="mobile-nav-links" aria-label="Мобильное меню">
                <a href="{{ route('main_page') }}" class="mobile-nav-link {{ request()->routeIs('main_page') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Главная
                </a>
                <a href="{{ route('surveys.index') }}" class="mobile-nav-link {{ request()->routeIs('surveys.index') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Каталог опросов
                </a>
            </nav>

            <div class="mobile-nav-divider"></div>

            <div class="mobile-guest-actions">
                <a href="{{ route('login') }}" class="nav-link2" @click="mobileMenuOpen = false">Войти</a>
                <a href="{{ route('register') }}" class="nav-link1" @click="mobileMenuOpen = false">Регистрация</a>
            </div>
        @endauth
    </div>
</div>
