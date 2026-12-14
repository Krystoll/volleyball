<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Волейбольные площадки</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 15px;
            color: #222;
            max-width: 900px;
            margin: 20px auto;
            padding: 0 15px;
            line-height: 1.5;
        }
        nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ccc;
        }
        nav a {
            color: #0645ad;
            text-decoration: none;
        }
        nav a:hover {
            text-decoration: underline;
        }
        nav .right {
            margin-left: auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        hr {
            border: none;
            border-top: 1px solid #ddd;
            margin: 15px 0;
        }
        .message-success {
            background: #e6f4ea;
            border: 1px solid #b7dfc2;
            padding: 8px 12px;
            margin-bottom: 15px;
        }
        .message-error {
            background: #fdecea;
            border: 1px solid #f5c2c0;
            padding: 8px 12px;
            margin-bottom: 15px;
        }
        .message-error ul {
            margin: 0;
            padding-left: 20px;
        }
        .table-responsive { overflow-x: auto; }
        .form-control, .form-select { box-sizing: border-box; max-width: 100%; }
        button {
            padding: 4px 10px;
            font-size: 14px;
            cursor: pointer;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 15px;
        }
        table, th, td {
            border: 1px solid #ccc;
        }
        th, td {
            padding: 6px 10px;
            text-align: left;
        }
        th {
            background: #f5f5f5;
        }
        input, select, textarea {
            font-size: 14px;
            padding: 4px 6px;
        }
    </style>
</head>
<body>

<nav>
    <a href="{{ route('home') }}">VolleyBooking</a>
    <a href="{{ route('tournaments.index') }}">Турниры</a>

    @auth
        <a href="{{ route('open-games.index') }}">Открытые игры</a>
        <a href="{{ route('bookings.index') }}">Бронирования</a>
        <a href="{{ route('bookings.create') }}">Забронировать</a>
        @if(auth()->user()->hasRole('admin', 'manager'))
            <a href="{{ route('courts.index') }}">Площадки</a>
            <a href="{{ route('types.index') }}">Типы</a>
        @endif

        <div class="right">
            <span>{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit">Выйти</button>
            </form>
        </div>
    @else
        <div class="right">
            <a href="{{ route('login') }}">Войти</a>
            <a href="{{ route('register') }}">Регистрация</a>
        </div>
    @endauth
</nav>

<hr>

@if(session('success'))
    <div class="message-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="message-error">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@yield('content')

</body>
</html>
