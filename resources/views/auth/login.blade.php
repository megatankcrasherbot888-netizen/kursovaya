<x-app-layout>
    <div class="form-container2">
        <div class="auth-header">
            <span class="badge badge-purple">Добро пожаловать</span>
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

            <div class="auth-remember-row">
                <input id="remember_me" type="checkbox" name="remember">
                <label for="remember_me">Запомнить меня</label>
            </div>

            <div class="auth-footer-row">
                <a href="{{ route('register') }}" class="auth-alt-link">
                    Нет аккаунта?
                </a>
                <button type="submit" class="btn-primary">Войти</button>
            </div>
        </form>
    </div>
</x-app-layout>
