<x-app-layout>
    <div>

        @guest
            <h1>Добро пожаловать в Систему Опросов!</h1>
            <p style="margin-top: 20px; color: #666;">
                Чтобы проходить опросы или создавать свои, вам необходимо войти в систему.
            </p>
        @endguest

        @auth
            <h1>Привет, {{ Auth::user()->name }}!</h1>
            <p style="margin-top: 20px;">
                Вы успешно авторизованы. Ваша роль: <strong>{{ Auth::user()->role }}</strong>
            </p>

            <div style="margin-top: 40px; border: 1px dashed #ccc; padding: 20px;">
                <h3>Здесь будет список ваших опросов</h3>
                <p>(Этот блок мы сделаем позже)</p>
            </div>
        @endauth

    </div>
</x-app-layout>
