<footer class="survey-card" style="margin-top: auto; padding: 24px 32px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 24px;">
        <div>
            <a href="{{ route('main_page') }}" class="nav-brand">
                <svg width="34" height="34" viewBox="0 0 65 61" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="30.5" cy="30.5" r="25" stroke="#966EBD" stroke-width="11"/>
                    <rect x="20.7466" y="19.1206" width="24.0901" height="11" transform="rotate(44.7671 20.7466 19.1206)" fill="#FFC26D"/>
                    <rect x="30.0403" y="28.3389" width="38.507" height="11" transform="rotate(-45.2329 30.0403 28.3389)" fill="#FFC26D"/>
                </svg>
                <span>SurveyHub</span>
            </a>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 6px;">
                Современная платформа для сбора мнений и ИИ-аналитики.
            </p>
        </div>

        <div style="display: flex; gap: 40px;">
            <div>
                <h4 style="font-size: 0.9rem; margin-bottom: 8px; color: var(--brand-purple-dark);">Навигация</h4>
                <div style="display: flex; flex-direction: column; gap: 4px; font-size: 0.88rem; color: var(--text-secondary);">
                    <a href="{{ route('surveys.index') }}">Страница опросов</a>
                    <a href="{{ route('surveys.create') }}">Создать опрос</a>
                    @auth
                        <a href="{{ route('user.profile', Auth::user()) }}">Профиль</a>
                        <a href="{{ route('profile.edit') }}">Личный кабинет</a>
                    @endauth
                    @guest
                        <a href="{{ route('login') }}">Вход</a>
                        <a href="{{ route('register') }}">Регистрация</a>
                    @endguest
                </div>
            </div>

            <div>
                <h4 style="font-size: 0.9rem; margin-bottom: 8px; color: var(--brand-purple-dark);">Контакты</h4>
                <div style="display: flex; flex-direction: column; gap: 4px; font-size: 0.88rem; color: var(--text-secondary);">
                    <span>+7 999 888-77-66</span>
                    <span>survey@mail.ru</span>
                    <a href="https://vk.com/radiotech_professionalitet" target="_blank">Группа в ВК</a>
                    <a href="https://t.me/chrt_public" target="_blank">Telegram канал</a>
                </div>
            </div>
        </div>
    </div>
</footer>
