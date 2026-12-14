{{-- courts/index --}}
@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between mb-3">
    <h2>Площадки</h2>
    <a href="{{ route('courts.create') }}" class="btn btn-primary">Добавить</a>
</div>
<div class="table-responsive">
<table class="table">
    <tr><th>Название</th><th>Тип</th><th>Игроков</th><th>Цена/час</th><th>Активна</th><th></th></tr>
    @foreach($courts as $court)
    <tr>
        <td>{{ $court->name }}</td>
        <td>{{ $court->type->name }}</td>
        <td>{{ $court->max_players }}</td>
        <td>{{ $court->price_per_hour }}</td>
        <td>{{ $court->is_active ? 'Да' : 'Нет' }}</td>
        <td class="d-flex gap-2">
            <a href="{{ route('courts.edit', $court) }}" class="btn btn-sm btn-warning">Изменить</a>
            @if(auth()->user()->hasRole('admin'))
            <form method="POST" action="{{ route('courts.destroy', $court) }}" onsubmit="return confirm('Удалить?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Удалить</button>
            </form>
            @endif
        </td>
    </tr>
    @endforeach
</table>
</div>
{{ $courts->links() }}
@endsection