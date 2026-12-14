<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Tournament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TournamentController extends Controller
{
    public function index(): View
    {
        $tournaments = Tournament::withCount('teams')->orderBy('date')->orderBy('id')->paginate(10);

        return view('tournaments.index', compact('tournaments'));
    }

    public function show(Request $request, Tournament $tournament): View
    {
        $tournament->load([
            'teams' => fn ($query) => $query->orderBy('id'),
            'matches' => fn ($query) => $query->with(['firstTeam', 'secondTeam', 'court'])->orderBy('start_at')->orderBy('id'),
        ]);

        $canManage = $request->user()?->hasRole('admin', 'manager');
        $registered = $request->user() && $tournament->teams->contains('user_id', $request->user()->id);
        $courts = $canManage ? Court::where('is_active', true)->orderBy('name')->get() : collect();

        return view('tournaments.show', compact('tournament', 'canManage', 'registered', 'courts'));
    }

    public function create(): View
    {
        return view('tournaments.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'date' => 'required|date_format:Y-m-d',
            'max_teams' => 'required|integer|min:2|max:4294967295',
        ], [], ['name' => 'название', 'date' => 'дата', 'max_teams' => 'лимит команд']);

        $tournament = Tournament::create($data);

        return redirect()->route('tournaments.show', $tournament)->with('success', 'Турнир создан');
    }

    public function registerTeam(Request $request, Tournament $tournament): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:255'], [], ['name' => 'название команды']);

        DB::transaction(function () use ($request, $tournament, $data) {
            $tournament = Tournament::lockForUpdate()->findOrFail($tournament->id);
            $teams = $tournament->teams();

            if (! $tournament->registration_open) {
                throw ValidationException::withMessages(['name' => 'Регистрация закрыта.']);
            }

            if ((clone $teams)->where('user_id', $request->user()->id)->exists()) {
                throw ValidationException::withMessages(['name' => 'Вы уже зарегистрировали команду на этот турнир.']);
            }

            if ($teams->count() >= $tournament->max_teams) {
                throw ValidationException::withMessages(['name' => 'Все места на турнире заняты.']);
            }

            $teams->create($data + ['user_id' => $request->user()->id]);
        }, 3);

        return redirect()->route('tournaments.show', $tournament)->with('success', 'Команда зарегистрирована');
    }

    public function closeRegistration(Tournament $tournament): RedirectResponse
    {
        $tournament->update(['registration_open' => false]);

        return redirect()->route('tournaments.show', $tournament)->with('success', 'Регистрация закрыта');
    }
}
