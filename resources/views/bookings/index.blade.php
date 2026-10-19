@extends('layouts.app')
@section('content')
<h2>Бронирования</h2>
<table class="table align-middle">
    <tr><th>Площадка</th><th>Клиент</th><th>Период</th><th>Игроков</th><th>Сумма</th><th>Статус</th><th></th></tr>
    @foreach($bookings as $b)
    <tr>
        <td>{{ $b->court->name }}<br><small class="text-muted">{{ $b->court->type->name }}</small></td>
        <td>{{ $b->user->name }}</td>
        <td>{{ $b->start_at->format('d.m.Y H:i') }} – {{ $b->end_at->format('H:i') }}</td>
        <td>{{ $b->players_count }}</td>
        <td>{{ $b->total_price }} ₽</td>
        <td>
            @if(auth()->user()->hasRole('admin', 'manager'))
                <form method="POST" action="{{ route('bookings.status', $b) }}">
                    @csrf @method('PATCH')
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach(\App\Models\Booking::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($b->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                {{ \App\Models\Booking::STATUSES[$b->status] }}
            @endif
        </td>
        <td class="d-flex gap-2">
            <a href="{{ route('bookings.edit', $b) }}" class="btn btn-sm btn-warning">Изменить</a>
            <form method="POST" action="{{ route('bookings.destroy', $b) }}" onsubmit="return confirm('Удалить?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Удалить</button>
            </form>
        </td>
    </tr>
    @endforeach
</table>
{{ $bookings->links() }}
@endsection