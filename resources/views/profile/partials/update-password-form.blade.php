<section class="profile-card">
    <header>
        <h3>Обновление пароля</h3>
        <p>Убедитесь, что ваша учетная запись использует длинный и случайный пароль.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        @method('put')

        <div style="margin-bottom: 15px;">
            <label for="current_password">Текущий пароль</label>
            <input id="current_password" name="current_password" type="password"
                   class="@error('current_password', 'updatePassword') input-error @enderror">
            @error('current_password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-bottom: 15px;">
            <label for="password">Новый пароль</label>
            <input id="password" name="password" type="password"
                   class="@error('password', 'updatePassword') input-error @enderror">
            @error('password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-bottom: 15px;">
            <label for="password_confirmation">Повторите новый пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   class="@error('password_confirmation', 'updatePassword') input-error @enderror">
            @error('password_confirmation', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn-save">Обновить пароль</button>
    </form>
</section>
