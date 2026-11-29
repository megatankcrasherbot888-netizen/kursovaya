<div class="navbar-shell"
     x-data="{ mobileMenuOpen: false, userMenuOpen: false }"
     @keydown.escape.window="mobileMenuOpen = false; userMenuOpen = false"
     x-effect="document.body.classList.toggle('mobile-nav-open', mobileMenuOpen)">
    <header class="glass-navbar">
        <a href="{{ route('main_page') }}" class="nav-brand" @click="mobileMenuOpen = false; userMenuOpen = false">
            <svg viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
            </svg>
            <span class="nav-brand-text">
                <span class="nav-brand-title">Бланк</span>
                <span class="nav-brand-sub">онлайн-опросы</span>
            </span>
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
                @if(Auth::user()->is_admin)
                    <a href="{{ route('admin.surveys') }}" class="nav-item {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                        Админ-панель
                    </a>
                @endif
            @endauth
        </nav>

        <div class="nav-right">
            @auth
                @php
                    $navUser = Auth::user();
                    $navIsAdmin = (bool) $navUser->is_admin;
                    $navIsPro = !$navIsAdmin && $navUser->hasPro();
                @endphp
                <div class="user-menu-wrap" @click.outside="userMenuOpen = false">
                    <button type="button"
                            class="user-menu-trigger {{ $navIsAdmin ? 'is-admin' : ($navIsPro ? 'is-pro' : '') }}"
                            @click="userMenuOpen = !userMenuOpen"
                            :aria-expanded="userMenuOpen.toString()"
                            aria-haspopup="menu">
                        <img src="{{ $navUser->avatar_url }}"
                             alt="{{ $navUser->name }}"
                             class="{{ $navIsAdmin ? 'avatar-admin' : ($navIsPro ? 'avatar-pro' : '') }}">
                        <span class="user-pill-name {{ $navIsAdmin ? 'user-name-admin' : ($navIsPro ? 'user-name-pro' : '') }}">
                            {{ $navUser->name }}
                        </span>
                        @if($navIsAdmin)
                            <span class="nav-role-icon is-admin" title="Администратор" aria-label="Администратор">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                            </span>
                        @elseif($navIsPro)
                            <span class="nav-role-icon is-pro" title="Бланк Про" aria-label="Бланк Про">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                            </span>
                        @endif
                        <svg class="user-menu-chevron" :class="{ 'is-open': userMenuOpen }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    <div class="user-dropdown-menu"
                         x-show="userMenuOpen"
                         x-cloak
                         x-transition:enter="user-dropdown-enter"
                         x-transition:enter-start="user-dropdown-enter-start"
                         x-transition:enter-end="user-dropdown-enter-end"
                         x-transition:leave="user-dropdown-leave"
                         x-transition:leave-start="user-dropdown-leave-start"
                         x-transition:leave-end="user-dropdown-leave-end"
                         role="menu">
                        <div class="user-dropdown-head">
                            <div class="user-dropdown-name {{ $navIsAdmin ? 'user-name-admin' : ($navIsPro ? 'user-name-pro' : '') }}">
                                {{ $navUser->name }}
                            </div>
                            <div class="user-dropdown-email">{{ $navUser->email }}</div>
                            <div class="user-dropdown-status">
                                @if($navIsAdmin)
                                    <span class="badge-admin">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                        Администратор
                                    </span>
                                @elseif($navIsPro)
                                    <span class="badge-pro">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                                        Бланк Про до {{ $navUser->pro_expires_at?->format('d.m.Y') }}
                                    </span>
                                @else
                                    {{-- [PARTNER_MONETIZATION_PAUSED]
                                    <span class="badge badge-muted tabular-nums">
                                        Баланс: {{ number_format((float) $navUser->balance, 2, ',', ' ') }} ₽
                                    </span>
                                    --}}
                                    <span class="badge badge-muted">Бесплатный тариф</span>
                                @endif
                            </div>
                        </div>

                        <div class="user-dropdown-list">
                            <a href="{{ route('user.profile', $navUser) }}" class="user-dropdown-item" role="menuitem" @click="userMenuOpen = false">
                                <svg class="user-dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                <span>Мой профиль</span>
                            </a>

                            <a href="{{ route('profile.edit') }}" class="user-dropdown-item" role="menuitem" @click="userMenuOpen = false">
                                <svg class="user-dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <span>Личный кабинет</span>
                            </a>

                            <a href="{{ route('billing.index') }}" class="user-dropdown-item" role="menuitem" @click="userMenuOpen = false">
                                <svg class="user-dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="20" height="14" x="2" y="5" rx="2"/>
                                    <line x1="2" x2="22" y1="10" y2="10"/>
                                </svg>
                                <span>Подписка Про</span>
                            </a>

                            <button type="button" class="user-dropdown-item user-dropdown-theme-btn" onclick="toggleTheme()" role="menuitem">
                                <svg class="user-dropdown-icon theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4"/>
                                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                                </svg>
                                <svg class="user-dropdown-icon theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                                </svg>
                                <span>Тема</span>
                                <span class="theme-mode-pill">
                                    <span class="theme-label-light">Светлая</span>
                                    <span class="theme-label-dark">Тёмная</span>
                                </span>
                            </button>
                        </div>

                        <div class="user-dropdown-divider"></div>

                        <form method="POST" action="{{ route('logout') }}" class="user-dropdown-logout-form">
                            @csrf
                            <button type="submit" class="user-dropdown-item user-dropdown-logout" role="menuitem">
                                <svg class="user-dropdown-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" x2="9" y1="12" y2="12"/>
                                </svg>
                                <span>Выйти</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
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
                <a href="{{ route('login') }}" class="nav-link2">Войти</a>
                <a href="{{ route('register') }}" class="nav-link1">Регистрация</a>
            @endauth
        </div>

        <div class="nav-mobile-actions">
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
            @php
                $mobUser = Auth::user();
                $mobIsAdmin = (bool) $mobUser->is_admin;
                $mobIsPro = !$mobIsAdmin && $mobUser->hasPro();
            @endphp
            <div class="mobile-user-card {{ $mobIsAdmin ? 'is-admin' : ($mobIsPro ? 'is-pro' : '') }}">
                <a href="{{ route('user.profile', $mobUser) }}" class="mobile-user-link" @click="mobileMenuOpen = false">
                    <img src="{{ $mobUser->avatar_url }}"
                         alt="{{ $mobUser->name }}"
                         class="{{ $mobIsAdmin ? 'avatar-admin' : ($mobIsPro ? 'avatar-pro' : '') }}">
                    <div class="mobile-user-meta">
                        <span class="mobile-user-name {{ $mobIsAdmin ? 'user-name-admin' : ($mobIsPro ? 'user-name-pro' : '') }}">
                            {{ $mobUser->name }}
                        </span>
                        @if($mobIsAdmin)
                            <span class="badge-admin">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                                Админ
                            </span>
                        @elseif($mobIsPro)
                            <span class="badge-pro">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                                ПРО
                            </span>
                        @endif
                    </div>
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
                    Подписка Про
                </a>
                @if($mobIsAdmin)
                    <a href="{{ route('admin.surveys') }}" class="mobile-nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                        Админ-панель
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}" class="mobile-nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" @click="mobileMenuOpen = false">
                    Личный кабинет
                </a>
            </nav>

            <div class="mobile-nav-divider"></div>

            <button type="button" class="mobile-theme-row" onclick="toggleTheme()">
                <span class="mobile-theme-left">
                    <svg class="ui-icon theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                    </svg>
                    <svg class="ui-icon theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                    </svg>
                    <span>Тема оформления</span>
                </span>
                <span class="theme-mode-pill">
                    <span class="theme-label-light">Светлая</span>
                    <span class="theme-label-dark">Тёмная</span>
                </span>
            </button>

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

            <button type="button" class="mobile-theme-row" onclick="toggleTheme()">
                <span class="mobile-theme-left">
                    <svg class="ui-icon theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                    </svg>
                    <svg class="ui-icon theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                    </svg>
                    <span>Тема оформления</span>
                </span>
                <span class="theme-mode-pill">
                    <span class="theme-label-light">Светлая</span>
                    <span class="theme-label-dark">Тёмная</span>
                </span>
            </button>

            <div class="mobile-nav-divider"></div>

            <div class="mobile-guest-actions">
                <a href="{{ route('login') }}" class="nav-link2" @click="mobileMenuOpen = false">Войти</a>
                <a href="{{ route('register') }}" class="nav-link1" @click="mobileMenuOpen = false">Регистрация</a>
            </div>
        @endauth
    </div>
</div>
