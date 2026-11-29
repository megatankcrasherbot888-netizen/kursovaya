@php
    $currentMonthName = mb_strtolower(\Carbon\Carbon::now()->locale('ru')->translatedFormat('F'));
@endphp
<div class="top-users-card">
    <h4>Топ пользователей</h4>
    <p class="subtitle">по пройденным опросам за {{ $currentMonthName }}</p>

    @forelse($topUsers as $user)
        @php
            $topIsAdmin = !empty($user['is_admin']);
            $topIsPro = !$topIsAdmin && !empty($user['is_pro']);
        @endphp
        <div class="user-row">
            <img src="{{ $user['avatar'] }}"
                 alt="{{ $user['name'] }}"
                 class="user-avatar {{ $topIsAdmin ? 'avatar-admin' : ($topIsPro ? 'avatar-pro' : '') }}">
            <div class="user-info">
                <a href="{{ route('user.profile', $user['id']) }}" class="top-user-link">
                    <span class="name {{ $topIsAdmin ? 'user-name-admin' : ($topIsPro ? 'user-name-pro' : '') }}">
                        {{ $user['name'] }}
                    </span>
                    @if($topIsAdmin)
                        <span class="badge-admin">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                            Админ
                        </span>
                    @elseif($topIsPro)
                        <span class="badge-pro">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                            ПРО
                        </span>
                    @endif
                </a>
            </div>
            <div class="user-score">{{ $user['count'] }}</div>
        </div>
    @empty
        <p class="no-answers">Пока нет активности за {{ $currentMonthName }}.</p>
    @endforelse
</div>
