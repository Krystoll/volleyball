@extends('layouts.app')
@section('content')
@php $editing = isset($booking); @endphp

<h2>{{ $editing ? 'Изменить бронирование' : 'Оформить бронирование' }}</h2>

<form method="POST" style="max-width:500px"
      action="{{ $editing ? route('bookings.update', $booking) : route('bookings.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="mb-3"><label>Площадка</label>
        <select name="court_id" class="form-select">
            @foreach($courts as $court)
                <option value="{{ $court->id }}" @selected(old('court_id', $selectedCourt) == $court->id)>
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

    <div class="mb-3"><label>Комментарий</label>
        <textarea name="comment" class="form-control">{{ old('comment', $editing ? $booking->comment : '') }}</textarea></div>

    <div class="form-check mb-3">
        <input type="hidden" name="needs_referee" value="0">
        <input type="checkbox" name="needs_referee" value="1" id="needs-referee" class="form-check-input"
               @checked(old('needs_referee', $editing && $booking->referee_status !== null))>
        <label for="needs-referee" class="form-check-label">Нужен судья</label>
    </div>

    <button class="btn btn-success">Отправить заявку</button>
</form>
@endsection
