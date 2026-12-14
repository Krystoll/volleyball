<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenGameTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_can_join_and_leave_a_confirmed_game(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $player = User::factory()->create(['role' => 'client']);
        $otherPlayer = User::factory()->create(['role' => 'client']);
        $type = CourtType::create(['name' => 'Зал']);
        $court = Court::create([
            'court_type_id' => $type->id, 'name' => 'Зал № 1',
            'max_players' => 6, 'price_per_hour' => 1000, 'is_active' => true,
        ]);
        $game = Booking::create([
            'user_id' => $owner->id, 'court_id' => $court->id, 'players_count' => 4,
            'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour(),
            'status' => 'confirmed', 'total_price' => 1000,
        ]);

        $this->actingAs($owner)->put(route('open-games.open', $game), ['open_places' => 3])
            ->assertSessionHasErrors('open_places');
        $this->put(route('open-games.open', $game), ['open_places' => 1])
            ->assertSessionHasNoErrors();
        $this->post(route('open-games.join', $game))->assertForbidden();

        $this->actingAs($player)->get(route('open-games.index'))
            ->assertOk()->assertSee('Свободных мест: 1');
        $this->post(route('open-games.join', $game))->assertSessionHasNoErrors();
        $this->post(route('open-games.join', $game))->assertSessionHasNoErrors();
        $this->assertSame(1, $game->participants()->count());

        $this->actingAs($otherPlayer)->post(route('open-games.join', $game))
            ->assertSessionHasErrors('game');
        $this->actingAs($player)->delete(route('open-games.leave', $game))
            ->assertSessionHasNoErrors();
        $this->actingAs($otherPlayer)->post(route('open-games.join', $game))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)->get(route('bookings.edit', $game))
            ->assertOk()->assertSee('набор закроется');
        $this->put(route('bookings.update', $game), [
            'court_id' => $court->id, 'players_count' => 4,
            'start_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'end_at' => now()->addDays(2)->addHour()->format('Y-m-d H:i:s'),
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $game->fresh()->open_places);
        $this->assertSame(0, $game->participants()->count());
    }
}
