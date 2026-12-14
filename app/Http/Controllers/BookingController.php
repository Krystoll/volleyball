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
            $booking->fill($this->withPrice($data, $booking->id));

            if (auth()->user()->role === 'client' && $booking->isDirty()) {
                $booking->status = 'pending';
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
                if ($court->hasScheduleConflict($booking->start_at, $booking->end_at, $booking->id)) {
                    throw ValidationException::withMessages(['status' => 'Площадка уже занята на это время']);
                }
            }

            $booking->update($data);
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
            'comment' => 'nullable|string|max:500',
            'needs_referee' => 'sometimes|boolean',
        ]);
        unset($data['needs_referee']);

        return $data;
    }

    private function withPrice(array $data, ?int $ignoreBookingId = null): array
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

        // 3. Проверка: не занято ли это время?
        if ($court->hasScheduleConflict($start, $end, $ignoreBookingId)) {
            throw ValidationException::withMessages(['start_at' => 'Площадка уже занята на это время']);
        }

        // 4. Считаем итоговую цену (минуты переводим в часы и умножаем на цену)
        $data['total_price'] = round($start->diffInMinutes($end) / 60 * $court->price_per_hour, 2);

        return $data;
    }

    // Защита: клиент может трогать только свои брони
    private function authorizeBooking(Booking $booking): void
    {
        $user = auth()->user();
        abort_unless($user->role !== 'client' || $booking->user_id === $user->id, 403);
    }
}
