<x-app-layout>
    <div class="form-container2" data-aos="zoom-in">
        <div style="text-align: center; margin-bottom: 24px;">
            <span class="badge" style="margin-bottom: 8px;">Добро пожаловать</span>
            <h2>Вход в аккаунт</h2>
        </div>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div>
                <label for="email">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       class="@error('email') input-error @enderror">
                @error('email')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Пароль</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       class="@error('password') input-error @enderror">
                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; align-items: center; gap: 10px;">
                <input id="remember_me" type="checkbox" name="remember">
                <label for="remember_me" style="margin: 0; cursor: pointer;">Запомнить меня</label>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px;">
                <a href="{{ route('register') }}" style="font-size: 0.9rem; font-weight: 600; color: var(--brand-purple-dark);">
                    Нет аккаунта?
                </a>
                <button type="submit" class="btn-primary">Войти</button>
            </div>
        </form>
    </div>
</x-app-layout>
