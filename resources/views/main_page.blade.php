<x-app-layout>
    <div class="page-shell-wide">
        <section class="main-container">
            <div class="hero-content">
                <span class="badge badge-purple">Платформа опросов и аналитики</span>
                <h1 class="hero-title">Система для эффективного сбора мнений и наглядной визуализации результатов.</h1>
                <p class="hero-subtitle">
                    Создавайте интерактивные анкеты, делитесь ссылками и получайте автоматические сводные отчеты с помощью искусственного интеллекта.
                </p>
                <div class="hero-actions">
                    <a href="{{ route('surveys.index') }}" class="nav-link1">Перейти к опросам</a>
                    <a href="{{ route('surveys.create') }}" class="nav-link2">Создать опрос</a>
                </div>
            </div>
            <div class="hero-mark" aria-hidden="true">
                <svg width="72" height="68" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g clip-path="url(#clip0_hero)">
                        <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                        <rect x="20.7466" y="19.1206" width="24.0901" height="11"
                              transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                        <rect x="30.0403" y="28.3389" width="38.507" height="11"
                              transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                    </g>
                    <defs>
                        <clipPath id="clip0_hero">
                            <rect width="65" height="61" fill="white"/>
                        </clipPath>
                    </defs>
                </svg>
            </div>
        </section>

        <div class="home-action-grid">
            <div class="question-card home-action-card">
                <div>
                    <h3>Проходите опросы</h3>
                    <p>Делитесь своим мнением в публичных анкетах других участников сообщества.</p>
                </div>
                <div>
                    <a href="{{ route('surveys.index') }}" class="nav-link2">Открыть каталог</a>
                </div>
            </div>

            <div class="question-card home-action-card">
                <div>
                    <h3>Создавайте свои исследования</h3>
                    <p>Удобный drag-and-drop конструктор, гибкая статистика и экспорт в PDF/Excel.</p>
                </div>
                <div>
                    <a href="{{ route('surveys.create') }}" class="nav-link2">Открыть конструктор</a>
                </div>
            </div>
        </div>

        <div class="home-bottom-grid">
            <div class="hero-stat-card">
                <span class="badge badge-purple">Живая статистика</span>
                <div class="hero-stat-number">
                    Опросов на платформе: {{ $totalSurveysCount }}
                </div>
                <p class="text-secondary">И это число растет с каждым днем благодаря активности наших авторов.</p>
            </div>

            @include('partials.top-users', ['topUsers' => $topUsers])
        </div>
    </div>
</x-app-layout>
