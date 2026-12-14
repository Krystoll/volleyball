@extends('layouts.app')

@section('content')
<h1>Открытые игры</h1>

@forelse($games as $game)
    @php
        $capacity = min($game->open_places, $game->court->max_players - $game->players_count);
        $remaining = max(0, $capacity - $game->participants_count);
    @endphp
    <section class="game-row">
        <h2>{{ $game->court->name }}</h2>
        <p>{{ $game->start_at->format('d.m.Y H:i') }} — {{ $game->end_at->format('d.m.Y H:i') }}</p>
        <p>Свободных мест: {{ $remaining }}</p>

        @if($game->joined_count)
            <form method="POST" action="{{ route('open-games.leave', $game) }}">
                @csrf
                @method('DELETE')
                <button type="submit">Отменить запись</button>
            </form>
        @elseif($remaining && $game->user_id !== auth()->id())
            <form method="POST" action="{{ route('open-games.join', $game) }}">
                @csrf
                <button type="submit">Записаться</button>
            </form>
        @endif
    </section>
@empty
    <p>Сейчас открытых игр нет.</p>
@endforelse

{{ $games->links() }}
@endsection
