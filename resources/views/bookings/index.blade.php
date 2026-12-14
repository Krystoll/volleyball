@extends('layouts.app')
@section('content')
<h2>Бронирования</h2>
<div class="table-responsive">
<table class="table align-middle">
    <tr><th>Площадка</th><th>Клиент</th><th>Период</th><th>Игроков</th><th>Сумма</th><th>Статус</th><th>Судья</th><th>Действия</th></tr>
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
        <td>
            @if($b->referee_status === null)
                Не запрошен
            @else
                <div>{{ \App\Models\Booking::REFEREE_STATUSES[$b->referee_status] }}</div>
                @if($b->referee_name)
                    <div>{{ $b->referee_name }}</div>
                @endif

                @if(auth()->user()->hasRole('admin', 'manager'))
                    <form method="POST" action="{{ route('bookings.referee', $b) }}" class="mt-2 vstack gap-2">
                        @csrf @method('PATCH')
                        <select name="referee_status" class="form-select form-select-sm" aria-label="Решение по судье" required>
                            <option value="">Выберите решение</option>
                            @foreach(['assigned', 'unavailable'] as $status)
                                <option value="{{ $status }}" @selected($b->referee_status === $status)>
                                    {{ \App\Models\Booking::REFEREE_STATUSES[$status] }}
                                </option>
                            @endforeach
                        </select>
                        <input name="referee_name" class="form-control form-control-sm" aria-label="Имя судьи"
                               placeholder="Имя судьи" maxlength="255" value="{{ $b->referee_name }}">
                        <button class="btn btn-sm btn-outline-primary">Сохранить решение</button>
                    </form>
                @endif
            @endif
        </td>
        <td><div class="d-flex flex-wrap gap-2">
            <a href="{{ route('bookings.edit', $b) }}" class="btn btn-sm btn-warning">Изменить</a>
            <form method="POST" action="{{ route('bookings.destroy', $b) }}" onsubmit="return confirm('Удалить?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger">Удалить</button>
            </form>
        </div></td>
    </tr>
    @endforeach
</table>
</div>
{{ $bookings->links() }}
@endsection
