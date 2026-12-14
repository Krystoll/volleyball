@extends('layouts.app')

@section('content')
<h1 class="h2">Создать турнир</h1>

<form method="POST" action="{{ route('tournaments.store') }}" style="max-width: 500px">
    @csrf
    <div class="mb-3">
        <label for="tournament-name" class="form-label">Название</label>
        <input id="tournament-name" name="name" class="form-control" maxlength="255" value="{{ old('name') }}" required>
    </div>
    <div class="mb-3">
        <label for="tournament-date" class="form-label">Дата</label>
        <input type="date" id="tournament-date" name="date" class="form-control" value="{{ old('date') }}" required>
    </div>
    <div class="mb-3">
        <label for="max-teams" class="form-label">Максимальное число команд</label>
        <input type="number" id="max-teams" name="max_teams" class="form-control" min="2" step="1" value="{{ old('max_teams') }}" required>
    </div>
    <button class="btn btn-primary">Создать турнир</button>
</form>
@endsection
