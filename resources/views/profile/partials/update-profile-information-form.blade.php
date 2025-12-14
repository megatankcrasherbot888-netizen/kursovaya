<section class="profile-card">
    <header>
        <h3>Данные аккаунта</h3>
        <p>Обновите информацию своей учетной записи и адрес электронной почты.</p>
    </header>

    {{-- Форма для имени/email --}}
    <form id="profile-info-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('patch')

        @php
            // Единая логика для заглушки (серый фон 808080)
            $avatarUrl = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
        @endphp

        {{-- БЛОК АВАТАРКИ --}}
        <div style="margin-bottom: 25px; text-align: center;">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар"
                 style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; border: 2px solid #ddd;">

            <div style="display: flex; justify-content: center; gap: 10px;">

                {{-- 1. КНОПКА/ПОЛЕ ДЛЯ СМЕНЫ/ЗАГРУЗКИ АВАТАРА --}}
                <label for="avatar_upload_input" class="nav-link2" style="cursor: pointer; display: inline-block;">
                    Сменить аватар
                </label>
                {{-- Это поле будет автоматически отправлять форму при выборе файла --}}
                <input id="avatar_upload_input" name="avatar" type="file" accept="image/*" style="display: none;">

                @error('avatar')
                <div class="error-message">{{ $message }}</div>
                @enderror

                {{-- 2. КНОПКА ДЛЯ УДАЛЕНИЯ АВАТАРА (отображается только при наличии аватара) --}}
                @if($user->avatar_path)
                    {{-- Для удаления используем скрытое поле remove_avatar, которое отправится при клике --}}
                    <button type="submit" name="remove_avatar" value="1"
                            class="nav-link2"
                            style="background-color: #dc3545; color: white; border: none; cursor: pointer; display: inline-block;">
                        Удалить аватар
                    </button>
                @endif
            </div>
        </div>

        {{-- ОСНОВНЫЕ ПОЛЯ (Имя и Email) --}}
        <div style="margin-bottom: 15px;">
            <label for="name">Имя</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required
                   class="@error('name') input-error @enderror">
            @error('name')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-bottom: 15px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required
                   class="@error('email') input-error @enderror">
            @error('email')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>

        {{-- Кнопка сохранения для имени/email --}}
        <button type="submit" class="btn-save">Сохранить</button>
    </form>
</section>

{{-- НОВЫЙ БЛОК: JAVASCRIPT для автоматической отправки формы --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const avatarInput = document.getElementById('avatar_upload_input');
        const form = document.getElementById('profile-info-form');

        // Автоматическая отправка формы при выборе файла
        avatarInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                // Если файл выбран, отправляем форму
                form.submit();
            }
        });
    });
</script>
