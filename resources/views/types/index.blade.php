{{-- types/index --}}
@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between mb-3">
    <h2>Типы площадок</h2>
    <a href="{{ route('types.create') }}" class="btn btn-primary">Добавить</a>
</div>
<div class="table-responsive">
<table class="table">
    <tr><th>Название</th><th>Площадок</th><th></th></tr>
    @foreach($types as $type)
    <tr>
        <td>{{ $type->name }}</td>
        <td>{{ $type->courts_count }}</td>
        <td class="d-flex gap-2">
            <a href="{{ route('types.edit', $type) }}" class="btn btn-sm btn-warning">Изменить</a>
            @if(auth()->user()->hasRole('admin'))
            <form method="POST" action="{{ route('types.destroy', $type) }}" onsubmit="return confirm('Удалить тип и все его площадки?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Удалить</button>
            </form>
            @endif
        </td>
    </tr>
    @endforeach
</table>
</div>
@endsection