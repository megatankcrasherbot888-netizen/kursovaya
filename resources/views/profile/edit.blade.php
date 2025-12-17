<x-app-layout>
    <div class="profile-container">

        <h1>Личный кабинет</h1>
        <a href="{{ route('user.profile', Auth::user()) }}" class="nav-link1" data-aos="zoom-in" data-aos-duration="500">
            Мой профиль
        </a>

        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="status-message" data-aos="zoom-in" data-aos-duration="500">
                Данные успешно обновлены!
            </div>
        @endif

        @include('profile.partials.update-profile-information-form')

        @include('profile.partials.update-password-form')

        @include('profile.partials.delete-user-form')

    </div>
</x-app-layout>
