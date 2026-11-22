<x-app-layout>
    <div class="profile-container">

        <h1>Личный кабинет</h1>
        <a href="{{ route('user.profile', Auth::user()) }}" class="nav-link1">
            Мой профиль
        </a>

        <div class="profile-monetization-summary glass-card" style="margin: 20px 0; padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div style="display: flex; gap: 24px; align-items: center; flex-wrap: wrap;">
                <div>
                    <span style="font-size: 0.82rem; color: var(--text-secondary); display: block; margin-bottom: 4px;">Текущий тариф</span>
                    <strong>
                        @if(Auth::user()->is_admin)
                            <span class="badge" style="background: rgba(150, 110, 189, 0.2); color: #966EBD;">Безлимитный доступ (Администратор)</span>
                        @elseif(Auth::user()->hasPro())
                            <span class="badge" style="background: rgba(255, 194, 109, 0.25); color: #b78103; font-weight: 700;">SurveyHub Pro до {{ Auth::user()->pro_expires_at?->format('d.m.Y') }}</span>
                        @else
                            <span style="color: var(--text-secondary);">Бесплатный тариф</span>
                        @endif
                    </strong>
                </div>
                <div style="border-left: 1px solid var(--border-color, rgba(150,110,189,0.2)); padding-left: 24px;">
                    <span style="font-size: 0.82rem; color: var(--text-secondary); display: block; margin-bottom: 4px;">Баланс автора</span>
                    <strong style="font-size: 1.25rem; color: #966EBD;">
                        {{ number_format(Auth::user()->balance, 2, ',', ' ') }} ₽
                    </strong>
                </div>
            </div>
            <a href="{{ route('billing.index') }}" class="nav-link2" style="padding: 9px 18px; font-weight: 600;">
                Управлять подпиской и доходом →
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
