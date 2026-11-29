<x-app-layout>
    <div class="profile-container">

        <div class="profile-header-bar">
            <h1>Личный кабинет</h1>
            <a href="{{ route('user.profile', Auth::user()) }}" class="nav-link2">
                Мой профиль
            </a>
        </div>

        <div class="profile-monetization-summary glass-card">
            <div class="profile-summary-metrics">
                <div>
                    <span class="profile-summary-label">Текущий тариф</span>
                    <strong>
                        @if(Auth::user()->is_admin)
                            <span class="badge badge-purple">Безлимитный доступ (Администратор)</span>
                        @elseif(Auth::user()->hasPro())
                            <span class="badge badge-gold">Бланк Про до {{ Auth::user()->pro_expires_at?->format('d.m.Y') }}</span>
                        @else
                            <span class="text-secondary">Бесплатный тариф</span>
                        @endif
                    </strong>
                </div>
                {{-- [PARTNER_MONETIZATION_PAUSED]
                <div class="profile-summary-divider">
                    <span class="profile-summary-label">Баланс автора</span>
                    <strong class="profile-summary-balance tabular-nums">
                        {{ number_format(Auth::user()->balance, 2, ',', ' ') }} ₽
                    </strong>
                </div>
                --}}
            </div>
            <a href="{{ route('billing.index') }}" class="nav-link1">
                Управление подпиской →
            </a>
        </div>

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
