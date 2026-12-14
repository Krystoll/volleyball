<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TournamentMatchController extends Controller
{
    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        $teamInTournament = Rule::exists('tournament_teams', 'id')->where('tournament_id', $tournament->id);
        $data = $request->validate([
            'first_team_id' => ['required', 'integer', $teamInTournament],
            'second_team_id' => ['required', 'integer', 'different:first_team_id', $teamInTournament],
            'court_id' => 'required|exists:courts,id',
            'start_at' => 'required|date|after:now',
            'end_at' => 'required|date|after:start_at',
        ], [], [
            'first_team_id' => 'первая команда', 'second_team_id' => 'вторая команда',
            'court_id' => 'площадка', 'start_at' => 'начало', 'end_at' => 'окончание',
        ]);

        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);

        DB::transaction(function () use ($tournament, $data, $start, $end) {
            $tournament = Tournament::lockForUpdate()->findOrFail($tournament->id);
            $court = Court::lockForUpdate()->findOrFail($data['court_id']);

            if (! $court->is_active) {
                throw ValidationException::withMessages(['court_id' => 'Эта площадка сейчас недоступна.']);
            }

            if ($court->hasScheduleConflict($start, $end)) {
                throw ValidationException::withMessages(['start_at' => 'Площадка уже занята на это время.']);
            }

            $teamIds = [$data['first_team_id'], $data['second_team_id']];
            $teamsArePlaying = $tournament->matches()->overlapping($start, $end)
                ->where(fn ($query) => $query->whereIn('first_team_id', $teamIds)->orWhereIn('second_team_id', $teamIds))
                ->exists();
            if ($teamsArePlaying) {
                throw ValidationException::withMessages(['start_at' => 'Одна из команд уже играет в это время.']);
            }

            $tournament->matches()->create($data);
        }, 3);

        return redirect()->route('tournaments.show', $tournament)->with('success', 'Матч добавлен');
    }

    public function updateScore(Request $request, Tournament $tournament, TournamentMatch $match): RedirectResponse
    {
        if ($match->end_at->isFuture()) {
            throw ValidationException::withMessages(['score' => 'Счёт можно внести после окончания матча.']);
        }

        $data = $request->validate([
            'first_team_score' => 'required|integer|min:0|max:4294967295',
            'second_team_score' => 'required|integer|min:0|max:4294967295',
        ], [], ['first_team_score' => 'счёт первой команды', 'second_team_score' => 'счёт второй команды']);

        $match->update($data);

        return redirect()->route('tournaments.show', $tournament)->with('success', 'Счёт сохранён');
    }
}
