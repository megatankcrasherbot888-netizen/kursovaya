<section class="question-card" data-aos="zoom-in" data-aos-duration="500">
        <h3>Обновление пароля</h3>
        <p>Убедитесь, что ваша учетная запись использует длинный и случайный пароль.</p>

    <form method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        @method('put')

        <div class="cabinet-field">
            <label for="current_password">Текущий пароль</label>
            <input id="current_password" name="current_password" type="password"
                   class="@error('current_password', 'updatePassword') input-error @enderror">
            @error('current_password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="password">Новый пароль</label>
            <input id="password" name="password" type="password"
                   class="@error('password', 'updatePassword') input-error @enderror">
            @error('password', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="password_confirmation">Повторите новый пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   class="@error('password_confirmation', 'updatePassword') input-error @enderror">
            @error('password_confirmation', 'updatePassword')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link2">Обновить пароль</button>
    </form>
</section>
