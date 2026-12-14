<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpenGameController extends Controller
{
    public function index(Request $request)
    {
        $games = Booking::where('status', 'confirmed')
            ->where('start_at', '>', now())
            ->where('open_places', '>', 0)
            ->whereHas('court', fn ($query) => $query->where('is_active', true))
            ->with('court')
            ->withCount(['participants', 'participants as joined_count' => fn ($query) =>
                $query->where('users.id', $request->user()->id)])
            ->orderBy('start_at')
            ->paginate(10);

        return view('bookings.open-games', compact('games'));
    }

    public function open(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        $data = $request->validate(['open_places' => 'required|integer|min:1|max:30']);

        DB::transaction(function () use ($booking, $data) {
            $game = Booking::lockForUpdate()->findOrFail($booking->id);
            $court = Court::lockForUpdate()->findOrFail($game->court_id);
            $this->checkAvailability($game, $court);

            if ($game->players_count + $data['open_places'] > $court->max_players) {
                throw ValidationException::withMessages([
                    'open_places' => 'Общее число игроков превышает вместимость площадки.',
                ]);
            }

            if ($data['open_places'] < $game->participants()->count()) {
                throw ValidationException::withMessages([
                    'open_places' => 'Уже записалось больше игроков.',
                ]);
            }

            $game->open_places = $data['open_places'];
            $game->save();
        }, 3);

        return back()->with('success', 'Набор открыт');
    }

    public function join(Request $request, Booking $booking)
    {
        $userId = $request->user()->id;
        abort_if($booking->user_id === $userId, 403);

        DB::transaction(function () use ($booking, $userId) {
            $game = Booking::lockForUpdate()->findOrFail($booking->id);
            $court = Court::lockForUpdate()->findOrFail($game->court_id);
            $this->checkAvailability($game, $court);

            if ($game->participants()->where('users.id', $userId)->exists()) {
                return;
            }

            $places = min($game->open_places, $court->max_players - $game->players_count);
            if ($game->participants()->count() >= $places) {
                throw ValidationException::withMessages(['game' => 'Свободных мест нет.']);
            }

            $game->participants()->attach($userId);
        }, 3);

        return back()->with('success', 'Вы записались на игру');
    }

    public function leave(Request $request, Booking $booking)
    {
        DB::transaction(function () use ($booking, $request) {
            $game = Booking::lockForUpdate()->findOrFail($booking->id);
            $game->participants()->detach($request->user()->id);
        }, 3);

        return back()->with('success', 'Ваша запись отменена');
    }

    private function checkAvailability(Booking $game, Court $court): void
    {
        if ($game->status !== 'confirmed' || ! $game->start_at->isFuture() || ! $court->is_active) {
            throw ValidationException::withMessages(['game' => 'Запись на эту игру закрыта.']);
        }
    }
}
