<section class="question-card">
    <h3>Данные аккаунта</h3>
    <p>Обновите информацию своей учетной записи и адрес электронной почты.</p>

    <form id="profile-info-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('patch')

        <div class="cabinet">
            <img src="{{ $user->avatar_url }}" alt="Аватар">

            <div class="cabinet-card">
                <label for="avatar_upload_input" class="nav-link2">
                    Сменить аватар
                </label>
                <input id="avatar_upload_input" name="avatar" type="file" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">

                @if($user->avatar_path)
                    <button type="submit" name="remove_avatar" value="1" class="btn-danger-glass">
                        Удалить аватар
                    </button>
                @endif
            </div>
        </div>

        @error('avatar')
        <div class="error-message" style="margin-bottom: 12px;">{{ $message }}</div>
        @enderror

        <div class="cabinet-field">
            <label for="name">Имя</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required
                   class="@error('name') input-error @enderror">
            @error('name')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div class="cabinet-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required
                   class="@error('email') input-error @enderror">
            @error('email')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="nav-link1">Сохранить</button>
    </form>
</section>
