<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Волейбольные площадки</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="{{ asset('css/volleybooking.css') }}" rel="stylesheet">
</head>
<body>

<header class="site-header">
<nav class="site-nav shell" aria-label="Основная навигация">
    <a class="wordmark" href="{{ route('home') }}">Volley<span>Booking</span></a>
    <a href="{{ route('tournaments.index') }}" @if(request()->routeIs('tournaments.index')) aria-current="page" @endif>Турниры</a>

    @auth
        <a href="{{ route('open-games.index') }}" @if(request()->routeIs('open-games.index')) aria-current="page" @endif>Открытые игры</a>
        <a href="{{ route('bookings.index') }}" @if(request()->routeIs('bookings.index')) aria-current="page" @endif>Бронирования</a>
        <a href="{{ route('bookings.create') }}" @if(request()->routeIs('bookings.create')) aria-current="page" @endif>Забронировать</a>
        @if(auth()->user()->hasRole('admin', 'manager'))
            <a href="{{ route('courts.index') }}" @if(request()->routeIs('courts.index')) aria-current="page" @endif>Площадки</a>
            <a href="{{ route('types.index') }}" @if(request()->routeIs('types.index')) aria-current="page" @endif>Типы</a>
        @endif

        <div class="nav-account">
            <span>{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit">Выйти</button>
            </form>
        </div>
    @else
        <div class="nav-account">
            <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Войти</a>
            <a href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Регистрация</a>
        </div>
    @endauth
</nav>
</header>

<main class="shell page-content">

@if(session('success'))
    <div class="message-success" role="status">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="message-error" role="alert">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@yield('content')
</main>

</body>
</html>
