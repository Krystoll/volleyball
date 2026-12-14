<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    // Список: клиент видит только свои брони, менеджер и админ все
    public function index()
    {
        $user = auth()->user();

        $bookings = Booking::with(['court.type', 'user'])
            ->when($user->role === 'client', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate(10);

        return view('bookings.index', compact('bookings'));
    }

    // Страница оформления брони
    public function create(Request $request)
    {
        return view('bookings.create', [
            'courts' => Court::where('is_active', true)->get(),
            'selectedCourt' => $request->query('court_id'), // ?court_id=3 из ссылки
        ]);
    }

    // Сохранение новой брони
    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($request, $data) {
            Booking::create($this->withPrice($data) + [
                'user_id' => auth()->id(),
                'referee_status' => $request->boolean('needs_referee') ? 'pending' : null,
            ]);
        }, 3);

        return redirect()->route('bookings.index')->with('success', 'Заявка отправлена, ждите подтверждения');
    }

    // Форма редактирования
    public function edit(Booking $booking)
    {
        $this->authorizeBooking($booking);

        return view('bookings.create', [
            'booking' => $booking,
            'courts' => Court::where('is_active', true)->get(),
            'selectedCourt' => $booking->court_id,
        ]);
    }

    // Обновление брони
    public function update(Request $request, Booking $booking)
    {
        $this->authorizeBooking($booking);

        $data = $this->validatedData($request);

        DB::transaction(function () use ($request, $booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $booking->fill($this->withPrice($data, $booking));

            if (auth()->user()->role === 'client' && $booking->isDirty()) {
                $booking->status = 'pending';
            }

            if ($booking->isDirty(['court_id', 'start_at', 'end_at', 'players_count'])) {
                $booking->closeRecruitment();
            }

            if (! $request->boolean('needs_referee', $booking->referee_status !== null)) {
                $booking->referee_status = null;
                $booking->referee_name = null;
            } elseif ($booking->referee_status === null || $booking->isDirty(['court_id', 'start_at', 'end_at'])) {
                $booking->referee_status = 'pending';
                $booking->referee_name = null;
            }

            $booking->save();
        }, 3);

        return redirect()->route('bookings.index')->with('success', 'Бронирование обновлено');
    }

    // Удаление
    public function destroy(Booking $booking)
    {
        $this->authorizeBooking($booking);
        $booking->delete();

        return redirect()->route('bookings.index')->with('success', 'Бронирование удалено');
    }

    // Смена статуса (только для manager и admin)
    public function updateStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled',
        ]);
        DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->status === 'cancelled' && $data['status'] !== 'cancelled') {
                $court = Court::lockForUpdate()->findOrFail($booking->court_id);
                $this->checkSlot($court, $booking->start_at, $booking->end_at, $booking->balls_count, $booking->id, 'status');
            }

            if ($data['status'] === 'cancelled') {
                $booking->closeRecruitment();
            }
            $booking->fill($data)->save();
        }, 3);

        return back()->with('success', 'Статус изменён');
    }

    public function updateReferee(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'referee_status' => 'required|in:assigned,unavailable',
            'referee_name' => 'required_if:referee_status,assigned|nullable|string|max:255',
        ], [
            'referee_name.required_if' => 'Укажите имя назначенного судьи.',
        ]);

        DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->referee_status === null) {
                throw ValidationException::withMessages(['referee_status' => 'Для этой брони судья не запрошен.']);
            }

            $booking->update([
                'referee_status' => $data['referee_status'],
                'referee_name' => $data['referee_status'] === 'assigned' ? $data['referee_name'] : null,
            ]);
        }, 3);

        return back()->with('success', 'Статус заявки на судью изменён');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'court_id' => 'required|exists:courts,id',
            'start_at' => 'required|date|after:now',          // только будущее время
            'end_at' => 'required|date|after:start_at',       // конец позже начала
            'players_count' => 'required|integer|min:2',
            'balls_count' => 'sometimes|required|integer|min:0|max:1000',
            'comment' => 'nullable|string|max:500',
            'needs_referee' => 'sometimes|boolean',
        ]);
        unset($data['needs_referee']);

        return $data;
    }

    private function withPrice(array $data, ?Booking $current = null): array
    {
        // Брони и матчи блокируют одну и ту же площадку до сохранения.
        $court = Court::lockForUpdate()->findOrFail($data['court_id']);
        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);

        // 1. Проверка: площадка активна?
        if (! $court->is_active) {
            throw ValidationException::withMessages(['court_id' => 'Эта площадка сейчас недоступна']);
        }

        // 2. Проверка: влезут ли игроки?
        if ($data['players_count'] > $court->max_players) {
            throw ValidationException::withMessages([
                'players_count' => "На этой площадке максимум {$court->max_players} игроков",
            ]);
        }

        $ballsCount = (int) ($data['balls_count'] ?? $current?->balls_count ?? 0);
        $this->checkSlot($court, $start, $end, $ballsCount, $current?->id);

        $useSavedBallPrice = $current && $current->court_id === $court->id && $current->balls_count > 0;
        $ballPrice = $useSavedBallPrice ? $current->ball_unit_price : $court->ball_price;
        $data['balls_count'] = $ballsCount;
        $data['ball_unit_price'] = $ballsCount ? $ballPrice : 0;

        $courtTotal = round($start->diffInMinutes($end) / 60 * $court->price_per_hour, 2);
        $data['total_price'] = round($courtTotal + $ballsCount * $ballPrice, 2);

        if ($data['total_price'] > 99999999.99) {
            throw ValidationException::withMessages(['end_at' => 'Итоговая стоимость превышает допустимую сумму.']);
        }

        return $data;
    }

    private function checkSlot(Court $court, Carbon $start, Carbon $end, int $ballsCount, ?int $ignoreId, string $conflictField = 'start_at'): void
    {
        $overlapping = Booking::overlapping($court->id, $start, $end, $ignoreId);
        $availableBalls = max(0, $court->balls_stock - (clone $overlapping)->sum('balls_count'));

        if ($ballsCount > $availableBalls) {
            throw ValidationException::withMessages([
                'balls_count' => "Доступно мячей на это время: {$availableBalls}.",
            ]);
        }

        if ($court->hasScheduleConflict($start, $end, $ignoreId)) {
            throw ValidationException::withMessages([$conflictField => 'Площадка уже занята на это время']);
        }
    }

    // Защита: клиент может трогать только свои брони
    private function authorizeBooking(Booking $booking): void
    {
        $user = auth()->user();
        abort_unless($user->role !== 'client' || $booking->user_id === $user->id, 403);
    }
}
