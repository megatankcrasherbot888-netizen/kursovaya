<x-app-layout>
    <div class="form-container" data-aos="zoom-in" data-aos-duration="500">

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <h2 style="text-align: center; margin-bottom: 20px;">Вход</h2>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div>
                <label for="email">Email</label>

                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       class="@error('email') input-error @enderror">

                @error('email')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="password">Пароль</label>

                <input id="password"
                       type="password"
                       name="password"
                       required
                       class="@error('password') input-error @enderror">

                @error('password')
                <div class="error-message">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit">Войти</button>
        </form>
    </div>
</x-app-layout>
