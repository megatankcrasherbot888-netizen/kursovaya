<x-app-layout>
    <div class="admin-container">

        <div class="admin-header-bar">
            <div>
                <span class="badge badge-purple">Администрирование</span>
                <h1>Управление пользователями</h1>
            </div>

            <div class="admin-nav">
                <a href="{{ route('admin.surveys') }}" class="{{ request()->routeIs('admin.surveys') ? 'active' : '' }}">
                    Опросы
                </a>
                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    Пользователи
                </a>
                <a href="{{ route('admin.finance') }}" class="{{ request()->routeIs('admin.finance') ? 'active' : '' }}">
                    Финансы
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="status-message">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="error-alert">
                {{ session('error') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.users') }}" class="admin-search-form">
            <input type="text"
                   name="search"
                   placeholder="Поиск пользователя по имени или email..."
                   value="{{ request('search') }}"
                   class="admin-input">
            <button type="submit" class="nav-link1">Найти</button>
            @if(request('search'))
                <a href="{{ route('admin.users') }}" class="nav-link2">Сбросить</a>
            @endif
        </form>

        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Имя</th>
                    <th>Email</th>
                    <th>Тариф</th>
                    <th>Создано опросов</th>
                    <th>Статус</th>
                    <th style="text-align: right;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    @php
                        $rowIsAdmin = (bool) $user->is_admin;
                        $rowIsPro = !$rowIsAdmin && $user->hasPro();
                    @endphp
                    <tr>
                        <td class="cell-nowrap">
                            <a href="{{ route('user.profile', $user) }}"
                               class="author-link {{ $rowIsAdmin ? 'user-name-admin is-admin' : ($rowIsPro ? 'user-name-pro is-pro' : '') }}">
                                {{ $user->name }}
                            </a>
                        </td>
                        <td class="text-secondary">{{ $user->email }}</td>
                        <td>
                            <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 4px;">
                                @if($rowIsAdmin)
                                    <span class="badge-admin">Администратор</span>
                                @elseif($rowIsPro)
                                    <span class="badge badge-gold">
                                        ПРО до {{ $user->pro_expires_at?->format('d.m.y') }}
                                    </span>
                                @else
                                    <span class="badge badge-muted">
                                        Бесплатный
                                    </span>
                                @endif
                                {{-- [PARTNER_MONETIZATION_PAUSED]
                                <span class="text-brand" style="font-size: 0.8125rem; font-weight: 600;">
                                    {{ number_format((float) $user->balance, 2, ',', ' ') }} ₽
                                </span>
                                --}}
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-purple">{{ $user->surveys_count }}</span>
                        </td>
                        <td class="cell-nowrap">
                            @if($user->is_banned)
                                <span class="badge-blocked">Забанен</span>
                            @else
                                <span class="badge-success">Активен</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <div class="admin-actions-cell">
                                <a href="{{ route('user.profile', $user) }}" class="nav-link2 btn-sm">
                                    Профиль
                                </a>
                                <form action="{{ route('admin.user.toggle_ban', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="{{ $user->is_banned ? 'nav-link2 btn-sm' : 'btn-danger-glass btn-sm' }}">
                                        {{ $user->is_banned ? 'Разблокировать' : 'Заблокировать' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 32px;" class="text-muted">
                            Пользователи не найдены
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @include('partials.pagination', ['items' => $users])
    </div>
</x-app-layout>
