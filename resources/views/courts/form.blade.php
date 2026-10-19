{{-- courts/form --}}
@extends('layouts.app')
@section('content')
<h2>{{ $court->exists ? 'Редактирование площадки' : 'Новая площадка' }}</h2>
<form method="POST" style="max-width:500px"
      action="{{ $court->exists ? route('courts.update', $court) : route('courts.store') }}">
    @csrf
    @if($court->exists) @method('PUT') @endif

    <div class="mb-3"><label>Тип</label>
        <select name="court_type_id" class="form-select">
            @foreach($types as $t)
                <option value="{{ $t->id }}" @selected(old('court_type_id', $court->court_type_id) == $t->id)>{{ $t->name }}</option>
            @endforeach
        </select></div>
    <div class="mb-3"><label>Название</label>
        <input name="name" class="form-control" value="{{ old('name', $court->name) }}"></div>
    <div class="mb-3"><label>Описание</label>
        <textarea name="description" class="form-control">{{ old('description', $court->description) }}</textarea></div>
    <div class="mb-3"><label>Макс. игроков</label>
        <input type="number" name="max_players" class="form-control" value="{{ old('max_players', $court->max_players) }}"></div>
    <div class="mb-3"><label>Цена за час, ₽</label>
        <input type="number" step="0.01" name="price_per_hour" class="form-control" value="{{ old('price_per_hour', $court->price_per_hour) }}"></div>
    <div class="form-check mb-3">
        <input type="checkbox" name="is_active" value="1" class="form-check-input"
               @checked(old('is_active', $court->exists ? $court->is_active : true))>
        <label class="form-check-label">Активна</label>
    </div>
    <button class="btn btn-success">Сохранить</button>
</form>
@endsection