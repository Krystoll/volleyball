<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtType;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TournamentTest extends TestCase
{
    use RefreshDatabase;

    public static function teamLimits(): array
    {
        return [[4, 'manager'], [10, 'admin']];
    }

    #[DataProvider('teamLimits')]
    public function test_registration_enforces_the_tournament_limit_and_one_team_per_user(int $limit, string $role): void
    {
        $staff = User::factory()->create(['role' => $role]);
        $tournament = $this->createTournament($staff, $limit);
        $url = route('tournaments.teams.store', $tournament);
        $this->app['auth']->forgetGuards();
        $this->post($url, ['name' => 'Гости'])->assertRedirectToRoute('login');

        for ($number = 1; $number <= $limit; $number++) {
            $client = User::factory()->create(['role' => 'client']);
            $this->actingAs($client)->post($url, ['name' => "Команда $number"])
                ->assertRedirectToRoute('tournaments.show', $tournament)->assertValid();

            if ($number === 1) {
                $this->post($url, ['name' => 'Повторная команда'])
                    ->assertInvalid(['name' => 'Вы уже зарегистрировали команду на этот турнир.']);
            }
        }

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->post($url, ['name' => 'Сверх лимита'])
            ->assertInvalid(['name' => 'Все места на турнире заняты.']);
        $this->assertDatabaseCount('tournament_teams', $limit);
        $this->get(route('tournaments.index'))->assertOk()->assertSeeText("$limit / $limit");
        $this->get(route('tournaments.show', $tournament))->assertOk()->assertSeeText("Команда $limit");
    }

    public function test_manager_can_close_registration_and_clients_cannot_manage_tournaments(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $client = User::factory()->create(['role' => 'client']);
        $tournament = $this->createTournament($manager);
        $closeUrl = route('tournaments.registration.close', $tournament);

        $this->actingAs($client)->get(route('tournaments.create'))->assertForbidden();
        $this->post(route('tournaments.store'), ['name' => 'Турнир', 'date' => '2027-01-15', 'max_teams' => 4])->assertForbidden();
        $this->patch($closeUrl)->assertForbidden();
        $this->post(route('tournaments.matches.store', $tournament))->assertForbidden();

        $this->actingAs($manager)->patch($closeUrl)->assertRedirectToRoute('tournaments.show', $tournament);
        $this->actingAs($client)->post(route('tournaments.teams.store', $tournament), ['name' => 'Опоздавшие'])
            ->assertInvalid(['name' => 'Регистрация закрыта.']);
        $this->assertDatabaseCount('tournament_teams', 0);
    }

    public function test_matches_and_bookings_share_the_schedule_and_staff_can_save_a_result(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['role' => 'client']);
        $tournament = $this->createTournament($manager);
        $otherTournament = $this->createTournament($manager);
        $firstTeam = $tournament->teams()->create(['name' => 'Синие', 'user_id' => $client->id]);
        $secondTeam = $tournament->teams()->create(['name' => 'Красные', 'user_id' => $manager->id]);
        $foreignTeam = $otherTournament->teams()->create(['name' => 'Зелёные', 'user_id' => $client->id]);
        $court = Court::create([
            'court_type_id' => CourtType::create(['name' => 'Зал'])->id,
            'name' => 'Площадка', 'max_players' => 12, 'price_per_hour' => 1000, 'is_active' => true,
        ]);
        $start = now()->addDay()->startOfHour();
        $slot = [
            'court_id' => $court->id,
            'start_at' => $start->toDateTimeString(),
            'end_at' => $start->copy()->addHour()->toDateTimeString(),
        ];
        $bookingData = $slot + ['players_count' => 6];
        $matchData = $slot + ['first_team_id' => $firstTeam->id, 'second_team_id' => $secondTeam->id];
        $matchUrl = route('tournaments.matches.store', $tournament);

        $this->actingAs($client)->post(route('bookings.store'), $bookingData)->assertValid();
        $booking = Booking::sole();
        $this->actingAs($manager)->post($matchUrl, $matchData)->assertInvalid('start_at');
        $this->post($matchUrl, array_replace($matchData, ['second_team_id' => $firstTeam->id]))->assertInvalid('second_team_id');
        $this->post($matchUrl, array_replace($matchData, ['second_team_id' => $foreignTeam->id]))->assertInvalid('second_team_id');
        $this->patch(route('bookings.status', $booking), ['status' => 'cancelled'])->assertValid();
        $this->post($matchUrl, $matchData)->assertRedirectToRoute('tournaments.show', $tournament)->assertValid();
        $match = TournamentMatch::sole();
        $this->post($matchUrl, $matchData)->assertInvalid('start_at');
        $this->patch(route('bookings.status', $booking), ['status' => 'confirmed'])->assertInvalid('status');

        $this->actingAs($client)->post(route('bookings.store'), $bookingData)->assertInvalid('start_at');
        $this->post(route('bookings.store'), array_replace($bookingData, [
            'start_at' => $slot['end_at'],
            'end_at' => $start->copy()->addHours(2)->toDateTimeString(),
        ]))->assertValid();
        $nextBooking = Booking::whereKeyNot($booking->id)->sole();
        $this->put(route('bookings.update', $nextBooking), $bookingData)->assertInvalid('start_at');
        $this->assertDatabaseHas('bookings', ['id' => $nextBooking->id, 'start_at' => $slot['end_at']]);

        $scoreUrl = route('tournaments.matches.score', [$tournament, $match]);
        $score = ['first_team_score' => 0, 'second_team_score' => 2];
        $this->patch($scoreUrl, $score)->assertForbidden();
        $this->actingAs($manager)->patch($scoreUrl, $score)->assertInvalid('score');

        $this->travelTo($match->end_at->copy()->addMinute());
        $this->patch(route('tournaments.matches.score', [$otherTournament, $match]), $score)->assertNotFound();
        $this->patch($scoreUrl, array_replace($score, ['first_team_score' => -1]))->assertInvalid('first_team_score');
        $this->patch($scoreUrl, $score)->assertRedirectToRoute('tournaments.show', $tournament)->assertValid();
        $this->assertDatabaseHas('tournament_matches', ['id' => $match->id] + $score);
        $this->actingAs($admin)->patch($scoreUrl, array_replace($score, ['first_team_score' => 1]))->assertValid();
        $this->actingAs($client)->get(route('tournaments.show', $tournament))->assertOk()
            ->assertSeeText('Площадка')->assertSeeText('Синие')->assertSeeText('Красные')->assertSeeText('1 : 2');
    }

    private function createTournament(User $staff, int $maxTeams = 4): Tournament
    {
        $this->actingAs($staff)->post(route('tournaments.store'), [
            'name' => "Турнир на $maxTeams команд",
            'date' => now()->addDay()->toDateString(),
            'max_teams' => $maxTeams,
        ])->assertRedirect()->assertValid();

        return Tournament::latest('id')->firstOrFail();
    }
}
