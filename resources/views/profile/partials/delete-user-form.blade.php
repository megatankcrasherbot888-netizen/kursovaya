<section class="question-card" data-aos="zoom-in" data-aos-duration="500">

        <h3>Удаление аккаунта</h3>
        <p>После удаления вашей учетной записи все ее ресурсы и данные будут безвозвратно удалены. Пожалуйста, будьте осторожны.</p>


    <form method="post" action="{{ route('profile.destroy') }}">
        @csrf
        @method('delete') <div class="cabinet-field">
            <label for="password_delete">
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

        <button type="submit" class="nav-link1" onclick="return confirm('Вы уверены, что хотите удалить аккаунт? Это действие необратимо!');">
            Удалить аккаунт
        </button>
    </form>
</section>
