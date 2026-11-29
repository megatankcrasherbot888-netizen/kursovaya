<x-app-layout>
    <div class="page-shell-wide">
        {{-- Секция 1: Hero --}}
        <section class="home-hero">
            <div class="hero-content">
                <span class="badge badge-purple">Платформа онлайн-опросов</span>
                <h1 class="hero-title">Создавайте опросы, собирайте ответы и анализируйте результаты.</h1>
                <p class="hero-subtitle">
                    Визуальный конструктор анкет с ветвлением, интерактивная аналитика в реальном времени, экспорт отчётов и выводы от GigaChat.
                </p>
                <div class="hero-actions">
                    <a href="{{ route('surveys.create') }}" class="nav-link1 btn-lg">Создать опрос</a>
                    <a href="{{ route('surveys.index') }}" class="nav-link2 btn-lg">Каталог опросов</a>
                </div>
            </div>

            <div class="hero-brand-card">
                <div class="hero-brand-logo" aria-hidden="true">
                    <svg width="112" height="112" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                        <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                        <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                    </svg>
                </div>
                <div class="hero-brand-name">Бланк</div>
                <div class="hero-brand-tagline">Онлайн-опросы и аналитика</div>
            </div>
        </section>

        {{-- Секция 2: 3 карточки возможностей --}}
        <section class="home-features-grid" aria-label="Возможности платформы">
            <article class="home-feature-card">
                <div class="feature-icon-box feature-icon-box-lg" aria-hidden="true">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                </div>
                <h3>Конструктор и ветвление</h3>
                <p>6 типов вопросов, 4 готовых шаблона, сценарии переходов по ответам и автосохранение черновиков.</p>
            </article>

            <article class="home-feature-card">
                <div class="feature-icon-box feature-icon-box-lg" aria-hidden="true">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
                </div>
                <h3>Живая аналитика</h3>
                <p>Графики по вопросам, шкала 1–10 с индексом лояльности, кросс-фильтр и обновление результатов онлайн.</p>
            </article>

            <article class="home-feature-card">
                <div class="feature-icon-box feature-icon-box-lg" aria-hidden="true">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/><path d="M19 3v4"/><path d="M21 5h-4"/></svg>
                </div>
                <h3>ИИ-отчёты и экспорт</h3>
                <p>Подробный разбор ответов от GigaChat и выгрузка в PDF, Excel, CSV и PNG в тарифе Бланк Про.</p>
            </article>
        </section>

        {{-- Секция 3: Ежемесячные рейтинги --}}
        <section class="home-bottom-grid">
            <div class="home-popular-card glass-card">
                <div class="home-card-head">
                    <div>
                        <h4>Популярные опросы</h4>
                        <p class="subtitle">по прохождениям за {{ $currentMonthName }}</p>
                    </div>
                    <a href="{{ route('surveys.index') }}" class="home-popular-all">Все опросы →</a>
                </div>

                @if($popularSurveys->isNotEmpty())
                    <div class="home-popular-list">
                        @foreach($popularSurveys as $popularSurvey)
                            @php
                                $popAuthor = $popularSurvey->user;
                                $popAuthorIsAdmin = (bool) ($popAuthor?->is_admin);
                                $popAuthorIsPro = !$popAuthorIsAdmin && ($popAuthor?->hasPro() ?? false);
                                $isOwnSurvey = Auth::check() && Auth::id() === $popularSurvey->user_id;
                            @endphp
                            <div class="home-popular-row">
                                <span class="popular-rank {{ $loop->iteration === 1 ? 'rank-1' : ($loop->iteration === 2 ? 'rank-2' : '') }}">#{{ $loop->iteration }}</span>

                                <div class="home-popular-info">
                                    <div class="survey-title-row">
                                        <a href="{{ route('surveys.show', $popularSurvey) }}" class="home-popular-title">
                                            {{ $popularSurvey->title }}
                                        </a>
                                        @if($popularSurvey->isBranched())
                                            <span class="badge badge-purple">С ветвлением</span>
                                        @endif
                                    </div>
                                    <div class="home-popular-meta tabular-nums">
                                        @if($popAuthor)
                                            <a href="{{ route('user.profile', $popAuthor) }}"
                                               class="author-link {{ $popAuthorIsAdmin ? 'user-name-admin' : ($popAuthorIsPro ? 'user-name-pro' : '') }}">
                                                {{ $popAuthor->name }}
                                            </a>
                                            <span>·</span>
                                        @endif
                                        <span>Вопросов: {{ $popularSurvey->questions_count }}</span>
                                        <span>·</span>
                                        <span>За месяц: {{ $popularSurvey->monthly_entries_count }}</span>
                                    </div>
                                </div>

                                @if($isOwnSurvey)
                                    <a href="{{ route('surveys.results', $popularSurvey) }}" class="nav-link2 btn-sm home-popular-cta">Результаты</a>
                                @else
                                    <a href="{{ route('surveys.show', $popularSurvey) }}" class="nav-link2 btn-sm home-popular-cta">Пройти</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="no-answers">Пока нет доступных публичных опросов.</p>
                @endif
            </div>

            @include('partials.top-users', ['topUsers' => $topUsers])
        </section>
    </div>
</x-app-layout>
