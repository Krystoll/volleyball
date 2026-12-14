@extends('layouts.app')

@section('content')
<h1 class="h2">Турниры</h1>

@if(auth()->user()?->hasRole('admin', 'manager'))
    <a href="{{ route('tournaments.create') }}" class="btn btn-primary mb-3">Создать турнир</a>
@endif

<div class="table-responsive" tabindex="0" role="region" aria-label="Список турниров">
    <table class="table align-middle">
        <thead>
            <tr><th scope="col">Турнир</th><th scope="col">Дата</th><th scope="col">Команды</th><th scope="col">Регистрация</th></tr>
        </thead>
        <tbody>
        @forelse($tournaments as $tournament)
            <tr>
                <th scope="row" class="text-break"><a href="{{ route('tournaments.show', $tournament) }}">{{ $tournament->name }}</a></th>
                <td>{{ $tournament->date->format('d.m.Y') }}</td>
                <td>{{ $tournament->teams_count }} / {{ $tournament->max_teams }}</td>
                <td>
                    @if(!$tournament->registration_open)
                        Закрыта
                    @elseif($tournament->teams_count >= $tournament->max_teams)
                        Мест нет
                    @else
                        Открыта
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Турниров пока нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $tournaments->links('pagination::bootstrap-5') }}
@endsection
