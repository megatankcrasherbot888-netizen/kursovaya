<x-app-layout>
    <div class="form-container2">

        <div style="text-align: center; margin-bottom: 24px;">
            <span class="badge" style="margin-bottom: 8px;">Создание профиля</span>
            <h2>Регистрация</h2>
        </div>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <div>
                <label for="name">Имя</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       class="@error('name') input-error @enderror">

                @error('name')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="email">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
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
                       autocomplete="new-password"
                       class="@error('password') input-error @enderror">

                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password_confirmation">Повторите пароль</label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       class="@error('password_confirmation') input-error @enderror">

                @error('password_confirmation')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px;">
                <a href="{{ route('login') }}" style="font-size: 0.9rem; font-weight: 600; color: var(--brand-purple-dark);">
                    Уже есть аккаунт?
                </a>

                <button type="submit" class="btn-primary">Зарегистрироваться</button>
            </div>
        </form>
    </div>
</x-app-layout>
