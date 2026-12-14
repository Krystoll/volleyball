<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BallRentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_prices_and_availability_include_ball_rentals(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $type = CourtType::create(['name' => 'Зал']);
        $court = Court::create([
            'court_type_id' => $type->id, 'name' => 'Зал № 1',
            'max_players' => 12, 'price_per_hour' => 1000, 'is_active' => true,
            'balls_stock' => 2, 'ball_price' => 150,
        ]);
        $start = now()->addDay()->startOfHour();
        $payload = [
            'court_id' => $court->id, 'players_count' => 6,
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $start->copy()->addMinutes(90)->format('Y-m-d H:i:s'),
        ];

        $this->actingAs($client)->post(route('bookings.store'), $payload + ['balls_count' => 3])
            ->assertSessionHasErrors('balls_count');
        $this->post(route('bookings.store'), $payload + ['balls_count' => 2])
            ->assertSessionHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame(1800.0, (float) $booking->total_price);
        $this->post(route('bookings.store'), $payload + ['balls_count' => 1])
            ->assertSessionHasErrors('balls_count');

        $court->update(['ball_price' => 300]);
        $this->get(route('bookings.index'))->assertOk()->assertSee('Мячи (2)');
        $this->put(route('bookings.update', $booking), $payload + ['balls_count' => 2])
            ->assertSessionHasNoErrors();
        $this->assertSame(150.0, (float) $booking->fresh()->ball_unit_price);
        $this->assertSame(1800.0, (float) $booking->fresh()->total_price);

        $legacy = Booking::create([
            'user_id' => $client->id, 'court_id' => $court->id, 'players_count' => 6,
            'start_at' => $start->copy()->addDays(2), 'end_at' => $start->copy()->addDays(2)->addHour(),
            'total_price' => 1000,
        ]);
        $this->get(route('bookings.edit', $legacy))->assertOk()->assertSee('Мячи в аренду');
        $this->assertSame(0, (int) $legacy->fresh()->balls_count);
        $this->assertSame(1000.0, (float) $legacy->fresh()->total_price);
    }
}
