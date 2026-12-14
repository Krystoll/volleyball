@extends('layouts.app')
@section('content')
@php $editing = isset($booking); @endphp

<h2>{{ $editing ? 'Изменить бронирование' : 'Оформить бронирование' }}</h2>

<form method="POST" style="max-width:500px"
      action="{{ $editing ? route('bookings.update', $booking) : route('bookings.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="mb-3"><label>Площадка</label>
        <select id="court_id" name="court_id" class="form-select">
            @foreach($courts as $court)
                <option value="{{ $court->id }}" data-hourly="{{ $court->price_per_hour }}"
                        data-ball-price="{{ $editing && $booking->court_id === $court->id && $booking->balls_count > 0 ? $booking->ball_unit_price : $court->ball_price }}"
                        data-stock="{{ $court->balls_stock }}" @selected(old('court_id', $selectedCourt) == $court->id)>
                    {{ $court->name }}: {{ $court->price_per_hour }} ₽/час, до {{ $court->max_players }} игроков
                </option>
            @endforeach
        </select></div>

    <div class="mb-3"><label>Начало</label>
        <input type="datetime-local" name="start_at" class="form-control"
               value="{{ old('start_at', $editing ? $booking->start_at->format('Y-m-d\TH:i') : '') }}"></div>

    <div class="mb-3"><label>Окончание</label>
        <input type="datetime-local" name="end_at" class="form-control"
               value="{{ old('end_at', $editing ? $booking->end_at->format('Y-m-d\TH:i') : '') }}"></div>

    <div class="mb-3"><label>Количество игроков</label>
        <input type="number" name="players_count" class="form-control"
               value="{{ old('players_count', $editing ? $booking->players_count : 6) }}"></div>

    <div class="mb-3">
        <label for="balls_count">Мячи в аренду</label>
        <input id="balls_count" name="balls_count" type="number" min="0" max="1000" required
               class="form-control" value="{{ old('balls_count', $booking->balls_count ?? 0) }}">
        <p id="ball_tariff"></p>
        <p id="booking_quote" aria-live="polite"></p>
    </div>

    <div class="mb-3"><label>Комментарий</label>
        <textarea name="comment" class="form-control">{{ old('comment', $editing ? $booking->comment : '') }}</textarea></div>

    <div class="form-check mb-3">
        <input type="hidden" name="needs_referee" value="0">
        <input type="checkbox" name="needs_referee" value="1" id="needs-referee" class="form-check-input"
               @checked(old('needs_referee', $editing && $booking->referee_status !== null))>
        <label for="needs-referee" class="form-check-label">Нужен судья</label>
    </div>

    @if($editing && $booking->open_places)
        <p>Если изменить площадку, время или число игроков в компании, набор закроется и записи участников будут отменены.</p>
    @endif

    <button class="btn btn-success">Отправить заявку</button>
</form>

<script>
    const court = document.querySelector('#court_id');
    const start = document.querySelector('[name="start_at"]');
    const end = document.querySelector('[name="end_at"]');
    const balls = document.querySelector('#balls_count');
    const tariff = document.querySelector('#ball_tariff');
    const quote = document.querySelector('#booking_quote');
    const money = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB' });

    function showQuote() {
        const selected = court.selectedOptions[0];
        if (!selected) {
            tariff.textContent = '';
            quote.textContent = '';
            return;
        }

        const unitPrice = Number(selected.dataset.ballPrice);
        balls.max = selected.dataset.stock;
        tariff.textContent = money.format(unitPrice) + ' за мяч на всю бронь. Всего у площадки: ' + balls.max + '.';

        const hours = (Date.parse(end.value + 'Z') - Date.parse(start.value + 'Z')) / 3600000;
        if (!(hours > 0) || balls.value === '' || !balls.validity.valid) {
            quote.textContent = '';
            return;
        }

        const courtTotal = Math.round(hours * Number(selected.dataset.hourly) * 100) / 100;
        const ballTotal = Number(balls.value) * unitPrice;
        quote.textContent = 'Площадка: ' + money.format(courtTotal) + ' · Мячи: ' +
            money.format(ballTotal) + ' · Итого: ' + money.format(courtTotal + ballTotal);
    }

    for (const field of [court, start, end, balls]) {
        field.addEventListener('input', showQuote);
    }
    showQuote();
</script>
@endsection
