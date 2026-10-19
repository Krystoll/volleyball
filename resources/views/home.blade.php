@extends('layouts.app')
@section('content')
<h1 class="mb-3">Каталог площадок</h1>

<form class="mb-4" method="GET">
    <select name="type" class="form-select w-auto d-inline" onchange="this.form.submit()">
        <option value="">Все типы</option>
        @foreach($types as $t)
            <option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>
        @endforeach
    </select>
</form>

<div class="row">
@foreach($courts as $court)
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5>{{ $court->name }}</h5>
                <span class="badge bg-secondary">{{ $court->type->name }}</span>
                <p class="mt-2">{{ $court->description }}</p>
                <p>До {{ $court->max_players }} игроков<br>{{ $court->price_per_hour }} ₽/час</p>
                <a href="{{ route('bookings.create', ['court_id' => $court->id]) }}" class="btn btn-primary">Забронировать</a>
            </div>
        </div>
    </div>
@endforeach
</div>
@endsection