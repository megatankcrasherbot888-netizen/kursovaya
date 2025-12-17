<x-app-layout>
    <div class="question-container">
        <div class="main-container" data-aos="zoom-in" data-aos-duration="500">
            <h1>Система для эффективного сбора мнений и наглядной визуализации результатов.</h1>
            <svg width="180" height="180" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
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

        <div class="main-container">
            <div class="question-card" data-aos="zoom-in" data-aos-duration="500">
                <p>Проходи опросы других пользователей</p>
                <a href="{{ route('surveys.index') }}" class="nav-link1">Пройти опрос</a>
            </div>
            <div class="question-card" data-aos="zoom-in" data-aos-duration="500">
                <p>Создавай свои опросы для других</p>
                <a href="{{ route('surveys.create') }}" class="nav-link2">Создать опрос</a>
            </div>
        </div>
        <div class="main-container" data-aos="zoom-in" data-aos-duration="500">
            <h1>Количество опросов на сайте: {{ $totalSurveysCount }}</h1>
            <p>И это число растет с каждым днем!</p>
        </div>

        <div class="top-users-card" data-aos="zoom-in" data-aos-duration="500">
            <h4>Топ пользователей:</h4>
            <p class="subtitle">по пройденным опросам за месяц</p>

            @foreach($topUsers as $user)
                <div class="user-row">
                    <img src="{{ $user['avatar'] }}" alt="avatar" class="user-avatar">
                    <div class="user-info">
                        <a href="{{ route('user.profile', $user['id']) }}">
                        <span class="name" style="color: {{ $user['is_admin'] ? '#966EBD' : 'black' }};">
                            {{ $user['name'] }}
                        </span>
                        </a>
                    </div>
                    <div class="user-score">{{ $user['count'] }}</div>
                </div>
            @endforeach
        </div>

    </div>
</x-app-layout>
