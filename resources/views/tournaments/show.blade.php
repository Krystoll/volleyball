@extends('layouts.app')

@section('content')
<h1 class="h2 text-break">{{ $tournament->name }}</h1>
<p><time datetime="{{ $tournament->date->toDateString() }}">{{ $tournament->date->format('d.m.Y') }}</time></p>

<section class="detail-section mb-4">
    <h2 class="h4">Команды ({{ $tournament->teams->count() }} / {{ $tournament->max_teams }})</h2>
    @if($tournament->teams->isNotEmpty())
        <ul>
            @foreach($tournament->teams as $team)
                <li class="text-break">{{ $team->name }}</li>
            @endforeach
        </ul>
    @else
        <p>Пока нет зарегистрированных команд.</p>
    @endif

    @if($registered)
        <p>Ваша команда зарегистрирована.</p>
    @endif

    @if(!$tournament->registration_open)
        <p>Регистрация закрыта.</p>
    @elseif($tournament->teams->count() >= $tournament->max_teams)
        <p>Все места заняты.</p>
    @elseif(!$registered)
        @auth
            <form method="POST" action="{{ route('tournaments.teams.store', $tournament) }}" class="mb-3" style="max-width: 500px">
                @csrf
                <label for="team-name" class="form-label">Название команды</label>
                <input id="team-name" name="name" class="form-control mb-2" maxlength="255" value="{{ old('name') }}" required>
                <button class="btn btn-primary">Зарегистрировать команду</button>
            </form>
        @else
            <a href="{{ route('login') }}">Войти для регистрации команды</a>
        @endauth
    @endif

    @if($canManage && $tournament->registration_open)
        <form method="POST" action="{{ route('tournaments.registration.close', $tournament) }}">
            @csrf @method('PATCH')
            <button class="btn btn-outline-secondary">Закрыть регистрацию</button>
        </form>
    @endif
</section>

<section class="detail-section mb-4">
    <h2 class="h4">Расписание и результаты</h2>
    <div class="table-responsive" tabindex="0" role="region" aria-label="Расписание и результаты">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th scope="col">Время</th><th scope="col">Площадка</th><th scope="col">Команды</th><th scope="col">Счёт</th></tr>
            </thead>
            <tbody>
            @forelse($tournament->matches as $match)
                <tr>
                    <td>
                        <time class="text-nowrap" datetime="{{ $match->start_at->toAtomString() }}">{{ $match->start_at->format('d.m H:i') }}</time><br>
                        <time class="text-nowrap" datetime="{{ $match->end_at->toAtomString() }}">{{ $match->end_at->format('d.m H:i') }}</time>
                    </td>
                    <td class="text-break">{{ $match->court->name }}</td>
                    <td class="text-break">{{ $match->firstTeam->name }}<br>{{ $match->secondTeam->name }}</td>
                    <td>
                        @if($match->first_team_score !== null)
                            <span class="text-nowrap">{{ $match->first_team_score }} : {{ $match->second_team_score }}</span>
                        @else
                            <span aria-label="Счёт не внесён">—</span>
                        @endif

                        @if($canManage && !$match->end_at->isFuture())
                            <form method="POST" action="{{ route('tournaments.matches.score', [$tournament, $match]) }}" class="mt-1 vstack gap-1">
                                @csrf @method('PATCH')
                                <input type="number" name="first_team_score" min="0" step="1" class="form-control form-control-sm"
                                       aria-label="Счёт команды {{ $match->firstTeam->name }}" value="{{ $match->first_team_score }}" required>
                                <input type="number" name="second_team_score" min="0" step="1" class="form-control form-control-sm"
                                       aria-label="Счёт команды {{ $match->secondTeam->name }}" value="{{ $match->second_team_score }}" required>
                                <button class="btn btn-sm btn-outline-primary">Сохранить счёт</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Матчи пока не назначены.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

@if($canManage)
    <section class="detail-section">
        <h2 class="h4">Добавить матч</h2>
        @if($tournament->teams->count() < 2)
            <p>Для матча нужны две зарегистрированные команды.</p>
        @elseif($courts->isEmpty())
            <p>Нет доступных площадок.</p>
        @else
            <form method="POST" action="{{ route('tournaments.matches.store', $tournament) }}" style="max-width: 500px">
                @csrf
                @foreach(['first_team_id' => 'Первая команда', 'second_team_id' => 'Вторая команда'] as $field => $label)
                    <div class="mb-3">
                        <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="form-select" required>
                            <option value="">Выберите команду</option>
                            @foreach($tournament->teams as $team)
                                <option value="{{ $team->id }}" @selected(old($field) == $team->id)>{{ $team->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="mb-3">
                    <label for="match-court" class="form-label">Площадка</label>
                    <select id="match-court" name="court_id" class="form-select" required>
                        <option value="">Выберите площадку</option>
                        @foreach($courts as $court)
                            <option value="{{ $court->id }}" @selected(old('court_id') == $court->id)>{{ $court->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="match-start" class="form-label">Начало</label>
                    <input type="datetime-local" id="match-start" name="start_at" class="form-control" value="{{ old('start_at') }}" required>
                </div>
                <div class="mb-3">
                    <label for="match-end" class="form-label">Окончание</label>
                    <input type="datetime-local" id="match-end" name="end_at" class="form-control" value="{{ old('end_at') }}" required>
                </div>
                <button class="btn btn-primary">Добавить матч</button>
            </form>
        @endif
    </section>
@endif
@endsection
