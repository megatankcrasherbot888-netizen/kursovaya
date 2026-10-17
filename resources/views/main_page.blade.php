<x-app-layout>
    <div class="question-container" style="max-width: 1140px;">
        <div class="main-container" data-aos="zoom-in">
            <div style="max-width: 640px;">
                <span class="badge" style="margin-bottom: 14px;">Платформа опросов и аналитики</span>
                <h1>Система для эффективного сбора мнений и наглядной визуализации результатов.</h1>
                <p style="color: var(--text-secondary); margin-top: 12px; font-size: 1.05rem;">
                    Создавайте интерактивные анкеты, делитесь ссылками и получайте автоматические сводные отчеты с помощью искусственного интеллекта.
                </p>
            </div>
            <svg width="160" height="160" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <g clip-path="url(#clip0_280_94)">
                    <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                    <rect x="20.7466" y="19.1206" width="24.0901" height="11"
                          transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                    <rect x="30.0403" y="28.3389" width="38.507" height="11"
                          transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                </g>
                <defs>
                    <clipPath id="clip0_280_94">
                        <rect width="65" height="61" fill="white"/>
                    </clipPath>
                </defs>
            </svg>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <div class="question-card" data-aos="zoom-in" style="display: flex; flex-direction: column; justify-content: space-between; gap: 18px;">
                <div>
                    <h3 style="font-size: 1.3rem; margin-bottom: 6px;">Проходите опросы</h3>
                    <p style="color: var(--text-secondary);">Делитесь своим мнением в публичных анкетах других участников сообщества.</p>
                </div>
                <a href="{{ route('surveys.index') }}" class="nav-link1" style="width: fit-content;">Перейти к опросам</a>
            </div>

            <div class="question-card" data-aos="zoom-in" style="display: flex; flex-direction: column; justify-content: space-between; gap: 18px;">
                <div>
                    <h3 style="font-size: 1.3rem; margin-bottom: 6px;">Создавайте свои исследования</h3>
                    <p style="color: var(--text-secondary);">Удобный drag-and-drop конструктор, гибкая статистика и экспорт в PDF/Excel.</p>
                </div>
                <a href="{{ route('surveys.create') }}" class="nav-link2" style="width: fit-content;">Создать опрос</a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 380px; gap: 24px; align-items: stretch;">
            <div class="main-container" data-aos="zoom-in" style="flex-direction: column; justify-content: center; align-items: flex-start;">
                <span class="badge badge-purple">Живая статистика</span>
                <h1 style="font-size: 2.4rem; color: var(--brand-purple-dark); margin: 8px 0;">
                    Опросов на платформе: {{ $totalSurveysCount }}
                </h1>
                <p style="color: var(--text-secondary);">И это число растет с каждым днем благодаря активности наших авторов!</p>
            </div>

            <div class="top-users-card" data-aos="zoom-in">
                <h4>Топ пользователей</h4>
                <p class="subtitle">по пройденным опросам за месяц</p>

                @foreach($topUsers as $user)
                    <div class="user-row">
                        <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                        <div class="user-info">
                            <a href="{{ route('user.profile', $user['id']) }}">
                                <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'var(--text-primary)' }};">
                                    {{ $user['name'] }}
                                </span>
                            </a>
                        </div>
                        <div class="user-score">{{ $user['count'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
