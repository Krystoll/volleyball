@extends('layouts.app')

@section('content')
<header class="catalog-header">
    <div>
        <h1>Волейбольные площадки</h1>
        <p>Выберите зал и оформите заявку на удобное время.</p>
    </div>
    <div class="court-marking" aria-hidden="true"><span></span></div>
</header>

<form class="catalog-filter" method="GET">
    <label for="court-type">Тип площадки</label>
    <select id="court-type" name="type" class="form-select" onchange="this.form.submit()">
        <option value="">Все типы</option>
        @foreach($types as $t)
            <option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="btn btn-outline-secondary">Показать</button></noscript>
</form>

<div class="court-grid">
    @forelse($courts as $court)
        <article class="court-card">
            <p class="court-type">{{ $court->type->name }}</p>
            <h2>{{ $court->name }}</h2>
            @if($court->description)
                <p class="court-description">{{ $court->description }}</p>
            @endif
            <div class="court-details">
                <span>До {{ $court->max_players }} игроков</span>
                <strong>{{ number_format($court->price_per_hour, 2, ',', ' ') }} ₽/час</strong>
            </div>
            <a href="{{ route('bookings.create', ['court_id' => $court->id]) }}" class="btn btn-primary">Забронировать</a>
        </article>
    @empty
        <p class="empty-state">Площадки по этому фильтру не найдены.</p>
    @endforelse
</div>
@endsection
