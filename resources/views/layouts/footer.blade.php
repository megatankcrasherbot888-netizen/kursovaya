<footer class="glass-footer">
    <div class="footer-inner">
        <div class="footer-info">
            <span class="badge badge-purple">Платформа онлайн-опросов</span>
            <p class="footer-desc">
                Удобный инструмент для проведения исследований, сбора обратной связи и автоматической аналитики результатов.
            </p>
            <p class="footer-copy">
                © {{ date('Y') }} Бланк. Все права защищены.
            </p>
        </div>

        <div class="footer-links-wrapper">
            <div class="footer-column">
                <h4>Навигация</h4>
                <div class="footer-column-list">
                    <a href="{{ route('surveys.index') }}">Страница опросов</a>
                    <a href="{{ route('surveys.create') }}">Создать опрос</a>
                    @auth
                        <a href="{{ route('user.profile', Auth::user()) }}">Профиль</a>
                        <a href="{{ route('profile.edit') }}">Личный кабинет</a>
                        <a href="{{ route('billing.index') }}">Подписка Про</a>
                    @endauth
                    @guest
                        <a href="{{ route('login') }}">Вход</a>
                        <a href="{{ route('register') }}">Регистрация</a>
                    @endguest
                </div>
            </div>

            <div class="footer-column">
                <h4>Контакты</h4>
                <div class="footer-column-list">
                    <span>+7 999 888-77-66</span>
                    <span>support@blank-opros.ru</span>
                    <a href="https://vk.com/radiotech_professionalitet" target="_blank" rel="noopener noreferrer">Группа в ВК</a>
                    <a href="https://t.me/chrt_public" target="_blank" rel="noopener noreferrer">Telegram канал</a>
                </div>
            </div>
        </div>
    </div>
</footer>
