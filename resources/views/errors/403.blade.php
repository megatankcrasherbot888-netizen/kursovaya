<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Доступ запрещен</title>
    @vite(['resources/js/app.js'])


    <style>


        .error-container {
            text-align: center;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 90%;
            min-width: 0;
            flex: 1;
            box-sizing: border-box;
        }

        h1 {
            font-size: 3rem;
            color: #dc3545;
            margin: 0 0 10px;
        }

        p {
            font-size: 1.2rem;
            color: #555;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>

<div class="wrapper">

    @include('layouts.navigation')
        <div class="error-container">
            <h1>403</h1>
            <h3>Доступ запрещен</h3>

            <p>
                {{ $exception->getMessage() ?: 'У вас нет прав для доступа к этой странице.' }}
            </p>

            <a href="{{ url('/') }}" class="btn">Вернуться на главную</a>
        </div>
    @include('layouts.footer')
</div>

</body>
</html>
