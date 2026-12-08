<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Title;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChampionTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_champion_is_awarded_after_year_end_and_remains_visible(): void
    {
        $users = collect([
            User::factory()->create(['name' => 'Premier', 'elo' => 1300, 'games_played' => 1]),
            User::factory()->create(['name' => 'Deuxième', 'elo' => 1400, 'games_played' => 2]),
            User::factory()->create(['name' => 'Égalité', 'elo' => 1300, 'games_played' => 1]),
        ]);
        $game = Game::create(['played_at' => '2026-12-31 23:59:59', 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => true, 'points' => 41, 'oudlers' => 2]);
        foreach ($users as $user) {
            $game->gamePlayers()->create(['user_id' => $user->id, 'role' => 'defenseur', 'score' => 0, 'elo_before' => 1200, 'elo_after' => 1200, 'elo_change' => 0]);
        }
        $nextGame = Game::create(['played_at' => '2027-01-01 00:00:00', 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => true, 'points' => 41, 'oudlers' => 2]);
        $nextGame->gamePlayers()->create(['user_id' => $users[1]->id, 'role' => 'preneur', 'score' => 200, 'elo_before' => 1200, 'elo_after' => 1400, 'elo_change' => 200]);

        $this->travelTo(Carbon::parse('2026-12-31 23:59:59'));
        $this->get('/leaderboard')->assertOk()->assertDontSee('Champion du monde 2026');
        $this->assertDatabaseCount('titles', 0);

        $this->travelTo(Carbon::parse('2027-01-01 00:00:00'));
        $this->get('/leaderboard')->assertOk()->assertSee('Champion du monde 2026');
        $this->assertDatabaseHas('titles', ['user_id' => $users[0]->id, 'type' => 'world_champion', 'year' => 2026, 'score' => 1300]);
        $this->assertDatabaseCount('titles', 1);

        $users[1]->update(['elo' => 9999]);
        $this->travelTo(Carbon::parse('2027-02-01'));
        $this->get('/leaderboard')->assertOk()->assertSee('Champion du monde 2026')->assertDontSee('Récompenses Wrapped');
        $this->assertSame($users[0]->id, Title::first()->user_id);
        $this->assertDatabaseCount('titles', 1);
    }

    public function test_no_title_is_awarded_without_a_participating_player(): void
    {
        $this->travelTo(Carbon::parse('2027-01-01'));
        User::factory()->create(['elo' => 9999, 'games_played' => 0]);
        $this->get('/leaderboard')->assertOk()->assertDontSee('Champion du monde 2026');
        $this->assertDatabaseCount('titles', 0);
    }
}