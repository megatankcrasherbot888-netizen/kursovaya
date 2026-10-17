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
        @auth
            @php
                $navAvatar = Auth::user()->avatar_path
                    ? asset('storage/' . Auth::user()->avatar_path)
                    : 'https://ui-avatars.com/api/?background=966EBD&color=fff&size=64&name=' . urlencode(Auth::user()->name);
            @endphp
            <a href="{{ route('user.profile', Auth::user()) }}" class="user-pill" title="Публичный профиль">
                <img src="{{ $navAvatar }}" alt="{{ Auth::user()->name }}">
                <span style="color: {{ Auth::user()->is_admin ? '#966EBD' : 'inherit' }};">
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
