<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefereeRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_request_a_referee_and_staff_can_decide_independently(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $manager = User::factory()->create(['role' => 'manager']);
        $admin = User::factory()->create(['role' => 'admin']);
        $court = Court::create([
            'court_type_id' => CourtType::create(['name' => 'Зал'])->id,
            'name' => 'Площадка', 'max_players' => 12, 'price_per_hour' => 1000, 'is_active' => true,
            'balls_stock' => 2, 'ball_price' => 150,
        ]);
        $start = now()->addDay()->startOfHour();
        $data = [
            'court_id' => $court->id,
            'start_at' => $start->toDateTimeString(),
            'end_at' => $start->copy()->addHour()->toDateTimeString(),
            'players_count' => 6,
            'balls_count' => 2,
            'needs_referee' => 1,
        ];

        $this->actingAs($client)->post(route('bookings.store'), $data)->assertRedirectToRoute('bookings.index');
        $booking = Booking::sole();
        $refereeUrl = route('bookings.referee', $booking);
        $this->get(route('bookings.index'))->assertOk()->assertSeeText('Ожидает решения');
        $this->patch($refereeUrl, ['referee_status' => 'unavailable'])->assertForbidden();

        $this->actingAs($manager)->get(route('bookings.index'))->assertOk()->assertSeeText('Сохранить решение');
        $this->patch(route('bookings.status', $booking), ['status' => 'confirmed'])->assertValid();
        $this->actingAs($client)->put(route('open-games.open', $booking), ['open_places' => 1])->assertValid();
        $this->actingAs($admin)->post(route('open-games.join', $booking))->assertValid();
        $this->actingAs($manager);
        $this->patch($refereeUrl, ['referee_status' => 'assigned'])->assertInvalid('referee_name');
        $this->patch($refereeUrl, ['referee_status' => 'assigned', 'referee_name' => 'Иван Петров'])->assertValid();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id, 'status' => 'confirmed', 'referee_status' => 'assigned', 'referee_name' => 'Иван Петров',
            'balls_count' => 2, 'total_price' => 1300, 'open_places' => 1,
        ]);
        $this->assertSame(1, $booking->participants()->count());

        $this->actingAs($client)->get(route('bookings.index'))->assertOk()->assertSeeText('Иван Петров');
        $this->put(route('bookings.update', $booking), $data)->assertValid();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed', 'referee_status' => 'assigned']);
        $data['end_at'] = $start->copy()->addHours(2)->toDateTimeString();
        $this->put(route('bookings.update', $booking), $data)->assertValid();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id, 'status' => 'pending', 'referee_status' => 'pending', 'referee_name' => null,
            'balls_count' => 2, 'total_price' => 2300, 'open_places' => 0,
        ]);
        $this->assertSame(0, $booking->participants()->count());

        $this->actingAs($admin)->patch($refereeUrl, ['referee_status' => 'unavailable'])->assertValid();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id, 'status' => 'pending', 'referee_status' => 'unavailable', 'referee_name' => null,
        ]);
        $this->actingAs($client)->get(route('bookings.index'))->assertSeeText('Судья недоступен');
    }
}
