<section class="question-card" data-aos="zoom-in" data-aos-duration="500">

        <h3>Данные аккаунта</h3>
        <p>Обновите информацию своей учетной записи и адрес электронной почты.</p>


    <form id="profile-info-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('patch')

        @php
            $avatarUrl = $user->avatar_path
                ? asset('storage/' . $user->avatar_path)
                : 'https://ui-avatars.com/api/?background=E6E6E6&color=000&size=120&name=' . urlencode($user->name);
        @endphp

        <div class="cabinet">
            <img src="{{ $avatarUrl }}"
                 alt="Аватар">

            <div class="cabinet-card">

                <label for="avatar_upload_input" class="nav-link2">
                    Сменить аватар
                </label>
                <input id="avatar_upload_input" name="avatar" type="file" accept="image/*" style="display: none;">

                @if($user->avatar_path)
                    <button type="submit" name="remove_avatar" value="1"
                            class="nav-link1">
                        Удалить аватар
                    </button>
                @endif
                @error('avatar')
                <div class="error-message">{{ $message }}</div>
                @enderror

            </div>
        </div>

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


<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
