<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use App\Services\WrappedService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WrappedTest extends TestCase
{
    use RefreshDatabase;

    public function test_yearly_totals_badges_and_pairwise_transfers_include_miseres(): void
    {
        $this->travelTo(Carbon::parse('2025-12-15 12:00:00'));
        $users = User::factory()->count(5)->create();
        $game = Game::create(['played_at' => '2025-06-01', 'nombre_joueurs' => 5, 'contract_type' => 'petite', 'contract_success' => true, 'points' => 41, 'oudlers' => 2]);
        foreach ($users as $index => $user) {
            $game->gamePlayers()->create(['user_id' => $user->id, 'role' => $index === 0 ? 'preneur' : ($index === 1 ? 'attaquant' : 'defenseur'), 'score' => [40, 65, -35, -35, -35][$index], 'elo_before' => 1000, 'elo_after' => 1000, 'elo_change' => 0]);
        }
        $game->miseres()->create(['user_id' => $users[1]->id, 'type' => 'tetes']);
        $result = app(WrappedService::class)->forYear(2025, $users[0]);

        $this->assertSame(1, $result['games']->count());
        $this->assertSame(40, $result['personal']['gained']);
        $this->assertEquals(50 / 3, $result['victim']['gained']);
        $this->assertSame($users[1]->name, $result['enemy']['name']);
        $this->assertEquals(10, $result['enemy']['lost']);
        $this->assertSame([$users[1]->name], $result['bestMates']->pluck('name')->all());
        $this->assertSame(40, $result['bestMates']->first()['points']);
        $this->assertSame($users[0]->name, collect($result['badges'])->firstWhere('title', 'Les bouts, à quoi ça sert ?')['winners'][0]);
        $this->assertSame([$users[1]->name], collect($result['badges'])->firstWhere('title', 'Miséreux')['winners']);
        $this->assertSame([$users[0]->name, $users[2]->name, $users[3]->name, $users[4]->name], collect($result['badges'])->firstWhere('title', 'Droitard')['winners']);
        $this->assertNull(app(WrappedService::class)->forYear(2024, $users[0])['personal']);

        $this->actingAs($users[0])->get('/wrapped?year=2025')
            ->assertOk()->assertSee('Wrapped 2025')->assertSee($users[1]->name)->assertSee('juin')
            ->assertSee('Du tarot, des copains, RIP sam, gg TT')->assertSee('Wrapped du tarot')->assertSee('Tout le monde le fait, nous aussi')
            ->assertSee('Étapes du Wrapped')->assertSee('Votre meilleur mate')->assertSee('Votre récapitulatif 2025')->assertSee('Ne pas partager')->assertSee('Précédent')->assertSee('Suivant');
        $this->actingAs($users[0])->get('/wrapped?year=2024')
            ->assertOk()->assertSee('Aucune partie enregistrée');
        $this->actingAs(User::factory()->create())->get('/wrapped?year=2025')
            ->assertOk()->assertSee('pas joué de partie cette année.')->assertSee('Les récompenses');
    }

    public function test_four_player_loss_and_ties_are_calculated_for_the_selected_year(): void
    {
        $users = User::factory()->count(4)->create();
        $game = Game::create(['played_at' => '2025-12-31 23:59:59', 'nombre_joueurs' => 4, 'contract_type' => 'garde', 'contract_success' => false, 'points' => 40, 'oudlers' => 2]);
        foreach ($users as $index => $user) {
            $game->gamePlayers()->create(['user_id' => $user->id, 'role' => $index === 0 ? 'preneur' : 'defenseur', 'score' => $index === 0 ? -156 : 52, 'elo_before' => 1000, 'elo_after' => 1000, 'elo_change' => 0]);
        }
        $result = app(WrappedService::class)->forYear(2025, $users[0]);

        $this->assertSame(156, $result['personal']['lost']);
        $this->assertSame(0, $result['personal']['best_win_streak']);
        $this->assertSame(1, $result['personal']['best_loss_streak']);
        $this->assertEquals(52, $result['enemy']['lost']);
        $this->assertNull($result['victim']);
        $this->assertCount(3, collect($result['badges'])->firstWhere('title', 'Champion')['winners']);
        $this->assertCount(3, collect($result['badges'])->firstWhere('title', 'Joueur le plus timide')['winners']);
        $this->assertSame([$users[0]->name], collect($result['badges'])->firstWhere('title', 'High risk, high reward')['winners']);
        $this->assertNull(collect($result['badges'])->firstWhere('title', 'Miséreux'));
        $this->assertNull(collect($result['badges'])->firstWhere('title', 'Droitard'));
        $this->assertCount(0, app(WrappedService::class)->forYear(2026, $users[0])['games']);
    }

    public function test_misere_badges_count_each_other_players_announcement_only_in_the_selected_year(): void
    {
        $this->travelTo(Carbon::parse('2025-12-15 12:00:00'));
        $users = User::factory()->count(5)->create();
        $game = Game::create(['played_at' => '2025-01-01', 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => true, 'points' => 41, 'oudlers' => 2]);
        foreach ($users->take(4) as $index => $user) {
            $game->gamePlayers()->create(['user_id' => $user->id, 'role' => $index === 0 ? 'preneur' : 'defenseur', 'score' => 0, 'elo_before' => 1000, 'elo_after' => 1000, 'elo_change' => 0]);
        }
        $game->miseres()->create(['user_id' => $users[0]->id, 'type' => 'tetes']);
        $game->miseres()->create(['user_id' => $users[0]->id, 'type' => 'atouts']);
        $game->miseres()->create(['user_id' => $users[1]->id, 'type' => 'tetes']);

        $otherYear = Game::create(['played_at' => '2026-01-01', 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => true, 'points' => 41, 'oudlers' => 2]);
        foreach ($users->slice(1) as $index => $user) {
            $otherYear->gamePlayers()->create(['user_id' => $user->id, 'role' => $index === 1 ? 'preneur' : 'defenseur', 'score' => 0, 'elo_before' => 1000, 'elo_after' => 1000, 'elo_change' => 0]);
        }
        $otherYear->miseres()->create(['user_id' => $users[4]->id, 'type' => 'tetes']);

        $result = app(WrappedService::class)->forYear(2025, $users[0]);
        $misereux = collect($result['badges'])->firstWhere('title', 'Miséreux');
        $droitard = collect($result['badges'])->firstWhere('title', 'Droitard');
        $this->assertSame([$users[0]->name], $misereux['winners']);
        $this->assertSame(2, $misereux['value']);
        $this->assertSame([$users[2]->name, $users[3]->name], $droitard['winners']);
        $this->assertSame(3, $droitard['value']);
        $this->assertSame(1, $result['personal']['miseres_suffered']);
        $this->actingAs($users[0])->get('/wrapped?year=2025')->assertOk()->assertSee('Miséreux')->assertSee('Droitard')->assertSee('misères subies');
    }

    public function test_personal_streaks_follow_played_order_roles_and_year_boundaries(): void
    {
        $users = User::factory()->count(2)->create();
        $games = [
            ['2025-01-07', 'preneur', true],
            ['2025-01-06', 'preneur', false],
            ['2025-01-05', 'preneur', false],
            ['2025-01-04', 'defenseur', true],
            ['2025-01-03', 'attaquant', true],
            ['2025-01-02', 'defenseur', false],
            ['2025-01-01', 'preneur', true],
            ['2024-12-31', 'preneur', true],
        ];
        foreach ($games as [$date, $role, $success]) {
            $game = Game::create(['played_at' => $date, 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => $success, 'points' => 41, 'oudlers' => 2]);
            $game->gamePlayers()->create(['user_id' => $users[0]->id, 'role' => $role, 'score' => 0, 'elo_before' => 1000, 'elo_after' => 1000, 'elo_change' => 0]);
        }
        $otherGame = Game::create(['played_at' => '2025-01-02 12:00:00', 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => false, 'points' => 40, 'oudlers' => 2]);
        $otherGame->gamePlayers()->create(['user_id' => $users[1]->id, 'role' => 'preneur', 'score' => 0, 'elo_before' => 1000, 'elo_after' => 1000, 'elo_change' => 0]);

        $result = app(WrappedService::class)->forYear(2025, $users[0]);
        $this->assertSame(3, $result['personal']['best_win_streak']);
        $this->assertSame(3, $result['personal']['best_loss_streak']);
        $this->actingAs($users[0])->get('/wrapped?year=2025')->assertOk()
            ->assertSee('Plus longue série de victoires')->assertSee('Plus longue série de défaites');
    }

    public function test_best_mates_include_defenders_and_only_positive_personal_scores(): void
    {
        $users = User::factory()->count(5)->create();
        foreach ([['2025-01-01', 30], ['2025-01-02', -100], ['2026-01-01', 200]] as [$date, $score]) {
            $game = Game::create(['played_at' => $date, 'nombre_joueurs' => 5, 'contract_type' => 'petite', 'contract_success' => false, 'points' => 40, 'oudlers' => 2]);
            foreach ($users as $index => $user) {
                $game->gamePlayers()->create(['user_id' => $user->id, 'role' => $index === 0 ? 'preneur' : ($index === 1 ? 'attaquant' : 'defenseur'), 'score' => $index === 2 ? $score : 0, 'elo_before' => 1200, 'elo_after' => 1200, 'elo_change' => 0]);
            }
        }
        $result = app(WrappedService::class)->forYear(2025, $users[2]);
        $this->assertSame([$users[3]->name, $users[4]->name], $result['bestMates']->pluck('name')->all());
        $this->assertSame([30, 30], $result['bestMates']->pluck('points')->all());
        $this->assertTrue(app(WrappedService::class)->forYear(2025, $users[0])['bestMates']->isEmpty());
    }

    public function test_leaderboard_badges_and_wrapped_link_are_seasonal_and_use_player_ids(): void
    {
        $users = User::factory()->count(3)->create(['name' => 'Même nom', 'games_played' => 1]);
        $game = Game::create(['played_at' => '2025-06-01', 'nombre_joueurs' => 4, 'contract_type' => 'petite', 'contract_success' => true, 'points' => 41, 'oudlers' => 2]);
        foreach ($users as $index => $user) {
            $game->gamePlayers()->create(['user_id' => $user->id, 'role' => $index === 0 ? 'preneur' : 'defenseur', 'score' => $index === 0 ? 50 : -25, 'elo_before' => 1200, 'elo_after' => 1200, 'elo_change' => 0]);
        }

        $this->travelTo(Carbon::parse('2025-12-31 23:59:59'));
        $response = $this->actingAs($users[0])->get('/leaderboard')->assertOk()
            ->assertSee('Récompenses Wrapped 2025')->assertSee('Champion')->assertSee('href="'.route('wrapped.show').'"', false);
        $badges = $response->viewData('badgesByPlayer');
        $this->assertContains('Champion', $badges[$users[0]->id]);
        $this->assertNotContains('Champion', $badges[$users[1]->id]);
        $this->assertContains('Accroche-toi', $badges[$users[1]->id]);
        $this->assertContains('Accroche-toi', $badges[$users[2]->id]);
        $this->get('/wrapped')->assertOk()->assertSee('Wrapped 2025');

        auth()->logout();
        $this->get('/leaderboard')->assertOk()->assertSee('Récompenses Wrapped 2025')->assertSee('Champion');
        $this->actingAs($users[0]);
        $this->travelTo(Carbon::parse('2025-12-01 00:00:00'));
        $this->get('/leaderboard')->assertOk()->assertSee('Récompenses Wrapped 2025');

        $this->travelTo(Carbon::parse('2026-01-01 00:00:00'));
        $this->get('/leaderboard')->assertOk()->assertSee('Récompenses Wrapped 2025');

        $this->travelTo(Carbon::parse('2026-01-31 23:59:59'));
        $this->get('/leaderboard')->assertOk()->assertSee('Récompenses Wrapped 2025')->assertSee('href="'.route('wrapped.show').'"', false);
        $this->get('/wrapped')->assertOk()->assertSee('Wrapped 2025');

        $this->travelTo(Carbon::parse('2026-02-01 00:00:00'));
        $this->get('/leaderboard')->assertOk()->assertDontSee('Champion')->assertDontSee('href="'.route('wrapped.show').'"', false);
        $this->get('/wrapped?year=2025')->assertOk()->assertDontSee('Les récompenses');
        $this->travelTo(Carbon::parse('2025-11-30 23:59:59'));
        $this->get('/leaderboard')->assertOk()->assertDontSee('Champion')->assertDontSee('href="'.route('wrapped.show').'"', false);
    }

    public function test_wrapped_requires_authentication_and_valid_year(): void
    {
        $this->get('/wrapped')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/wrapped?year=10000')->assertSessionHasErrors('year');
    }
}