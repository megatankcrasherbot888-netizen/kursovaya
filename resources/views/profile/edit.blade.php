<x-app-layout>
    <div class="profile-wrapper">

        <h2 style="margin-bottom: 20px;">Личный кабинет</h2>
        <a href="{{ route('user.profile', Auth::user()) }}" class="nav-link1" style="font-size: 1rem; padding: 8px 15px;">
            Мой профиль
        </a>

        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="status-message">
                Данные успешно обновлены!
            </div>
        @endif

        @include('profile.partials.update-profile-information-form')

        @include('profile.partials.update-password-form')

        @include('profile.partials.delete-user-form')

    </div>
</x-app-layout>
