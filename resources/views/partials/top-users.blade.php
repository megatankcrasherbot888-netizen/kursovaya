<div class="top-users-card">
    <h4>Топ пользователей</h4>
    <p class="subtitle">по пройденным опросам за месяц</p>

    @forelse($topUsers as $user)
        <div class="user-row">
            <img src="{{ $user['avatar'] }}" alt="{{ $user['name'] }}" class="user-avatar">
            <div class="user-info">
                <a href="{{ route('user.profile', $user['id']) }}">
                    <span class="name {{ $user['is_admin'] ? 'text-brand' : '' }}">
                        {{ $user['name'] }}
                    </span>
                </a>
            </div>
            <div class="user-score">{{ $user['count'] }}</div>
        </div>
    @empty
        <p class="no-answers">Пока нет активности за последний месяц.</p>
    @endforelse
</div>
