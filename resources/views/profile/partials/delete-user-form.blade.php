<section class="profile-card danger-zone">
    <header>
        <h3 style="color: #dc3545;">Удаление аккаунта</h3>
        <p>После удаления вашей учетной записи все ее ресурсы и данные будут безвозвратно удалены. Пожалуйста, будьте осторожны.</p>
    </header>

    <form method="post" action="{{ route('profile.destroy') }}">
        @csrf
        @method('delete') <div style="margin-bottom: 15px;">
            <label for="password_delete" style="color: #dc3545; font-weight: bold;">
                Для подтверждения введите ваш пароль
            </label>

            <input id="password_delete" name="password" type="password"
                   placeholder="Ваш текущий пароль"
                   class="@error('password', 'userDeletion') input-error @enderror"
                   required>

            @error('password', 'userDeletion')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn-danger" onclick="return confirm('Вы уверены, что хотите удалить аккаунт? Это действие необратимо!');">
            Удалить аккаунт
        </button>
    </form>
</section>
