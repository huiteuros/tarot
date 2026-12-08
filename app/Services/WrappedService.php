<?php

namespace App\Services;

use App\Models\Game;
use App\Models\User;
use Carbon\Carbon;

class WrappedService
{
    public function __construct(private TarotScoreService $scoreService) {}

    public static function isSeason(): bool
    {
        return in_array(now()->month, [12, 1], true);
    }

    public static function seasonYear(): int
    {
        return now()->year - (int) (now()->month === 1);
    }

    public function forYear(int $year, ?User $user = null): array
    {
        $games = Game::with(['gamePlayers.user', 'miseres'])
            ->where('played_at', '>=', Carbon::create($year, 1, 1)->startOfDay())
            ->where('played_at', '<', Carbon::create($year + 1, 1, 1)->startOfDay())
            ->orderBy('played_at')->orderBy('id')->get();

        $players = [];
        $rivals = [];
        $mates = [];
        $winStreak = 0;
        $lossStreak = 0;
        $bestWinStreak = 0;
        $bestLossStreak = 0;
        foreach ($games as $game) {
            foreach ($game->gamePlayers as $entry) {
                $id = $entry->user_id;
                if (!isset($players[$id])) {
                    $players[$id] = ['name' => $entry->user->name, 'games' => 0, 'wins' => 0, 'takes' => 0, 'oudlers' => 0, 'risky' => 0, 'small' => 0, 'gained' => 0, 'lost' => 0, 'net' => 0, 'miseres_announced' => 0, 'miseres_suffered' => 0];
                }
                $players[$id]['games']++;
                $won = in_array($entry->role, ['preneur', 'attaquant']) ? $game->contract_success : !$game->contract_success;
                $players[$id]['wins'] += (int) $won;
                if ($user && $id === $user->id) {
                    $winStreak = $won ? $winStreak + 1 : 0;
                    $lossStreak = $won ? 0 : $lossStreak + 1;
                    $bestWinStreak = max($bestWinStreak, $winStreak);
                    $bestLossStreak = max($bestLossStreak, $lossStreak);
                }
                $players[$id]['gained'] += max(0, $entry->score);
                $players[$id]['lost'] += max(0, -$entry->score);
                $players[$id]['net'] += $entry->score;
                $announced = $game->miseres->where('user_id', $id)->count();
                $players[$id]['miseres_announced'] += $announced;
                $players[$id]['miseres_suffered'] += $game->miseres->count() - $announced;
                if ($entry->role === 'preneur') {
                    $players[$id]['takes']++;
                    $players[$id]['oudlers'] += $game->oudlers;
                    $players[$id]['risky'] += (int) in_array($game->contract_type, ['garde_sans', 'garde_contre']);
                    $players[$id]['small'] += (int) ($game->contract_type === 'petite');
                }
            }
            if ($user) {
                $this->addRivalTransfers($game, $user->id, $rivals);
                $this->addMatePoints($game, $user->id, $mates);
            }
        }

        foreach ($players as &$player) {
            $player['take_rate'] = $player['takes'] / $player['games'] * 100;
            $player['win_rate'] = $player['wins'] / $player['games'] * 100;
            $player['risky_rate'] = $player['takes'] ? $player['risky'] / $player['takes'] * 100 : null;
            $player['small_rate'] = $player['takes'] ? $player['small'] / $player['takes'] * 100 : null;
            $player['avg_oudlers'] = $player['takes'] ? $player['oudlers'] / $player['takes'] : null;
            $player['absolute_net'] = abs($player['net']);
        }
        unset($player);

        $definitions = [
            ['Plus gros joueur', 'games', 'max', 'parties'],
            ['Joueur le plus timide', 'take_rate', 'min', '% de prises'],
            ['Fou du bus', 'take_rate', 'max', '% de prises'],
            ['High risk, high reward', 'risky_rate', 'max', '% de gardes sans ou contre'],
            ['Little risk, little reward', 'small_rate', 'max', '% de petites'],
            ['Les bouts, à quoi ça sert ?', 'avg_oudlers', 'min', 'bouts par prise'],
            ['Ça fait beaucoup de bouts là, non ?', 'avg_oudlers', 'max', 'bouts par prise'],
            ['Médaille du « on est là »', 'absolute_net', 'min', 'points de variation absolue'],
            ['Accroche-toi', 'win_rate', 'min', '% de victoires'],
            ['Champion', 'win_rate', 'max', '% de victoires'],
            ['Miséreux', 'miseres_announced', 'max', 'misères annoncées'],
            ['Droitard', 'miseres_suffered', 'max', 'misères subies'],
        ];
        $badges = [];
        foreach ($definitions as [$title, $key, $direction, $unit]) {
            $eligible = collect($players)->filter(fn ($player) => $player[$key] !== null);
            if ($eligible->isEmpty()) {
                continue;
            }
            $value = $direction === 'min' ? $eligible->min($key) : $eligible->max($key);
            if (in_array($key, ['miseres_announced', 'miseres_suffered']) && $value === 0) {
                continue;
            }
            $winners = $eligible->filter(fn ($player) => abs($player[$key] - $value) < 0.000001);
            $badges[] = ['title' => $title, 'value' => $value, 'unit' => $unit, 'winners' => $winners->pluck('name')->values()->all(), 'winner_ids' => $winners->keys()->all()];
        }

        $months = $games->groupBy(fn ($game) => $game->played_at->format('n'))->map(fn ($group) => $group->count());
        $failedContracts = $games->where('contract_success', false)->groupBy('contract_type')->map(fn ($group) => $group->count());
        $bestMonthCount = $months->max();
        $mostFailedCount = $failedContracts->max();
        $personal = $user ? ($players[$user->id] ?? null) : null;
        if ($personal !== null) {
            $personal['best_win_streak'] = $bestWinStreak;
            $personal['best_loss_streak'] = $bestLossStreak;
        }
        $enemy = collect($rivals)->filter(fn ($rival) => $rival['lost'] > 0)->sortByDesc('lost')->first();
        $victim = collect($rivals)->filter(fn ($rival) => $rival['gained'] > 0)->sortByDesc('gained')->first();
        $bestMatePoints = collect($mates)->max('points');
        $bestMates = collect($mates)->filter(fn ($mate) => $mate['points'] === $bestMatePoints)->values();

        return compact('games', 'players', 'personal', 'badges', 'enemy', 'victim', 'bestMates', 'months', 'bestMonthCount', 'failedContracts', 'mostFailedCount');
    }

    private function addMatePoints(Game $game, int $userId, array &$mates): void
    {
        $me = $game->gamePlayers->firstWhere('user_id', $userId);
        if (!$me || $me->score <= 0) {
            return;
        }

        foreach ($game->gamePlayers as $other) {
            if ($other->user_id === $userId || (($me->role === 'defenseur') !== ($other->role === 'defenseur'))) {
                continue;
            }
            if (!isset($mates[$other->user_id])) {
                $mates[$other->user_id] = ['name' => $other->user->name, 'points' => 0];
            }
            $mates[$other->user_id]['points'] += $me->score;
        }
    }

    private function addRivalTransfers(Game $game, int $userId, array &$rivals): void
    {
        $me = $game->gamePlayers->firstWhere('user_id', $userId);
        if (!$me) {
            return;
        }
        $attackers = $game->gamePlayers->whereIn('role', ['preneur', 'attaquant']);
        $defenders = $game->gamePlayers->where('role', 'defenseur');
        $score = $this->scoreService->calculateScore($game->contract_type, $game->points, $game->oudlers, $game->contract_success, $game->getBonusArray());
        foreach ($game->gamePlayers as $other) {
            if ($other->user_id === $userId) {
                continue;
            }
            $transfer = 0;
            if ($defenders->isNotEmpty() && (($me->role === 'defenseur') !== ($other->role === 'defenseur'))) {
                $attacker = $me->role === 'defenseur' ? $other : $me;
                $weight = $attacker->role === 'preneur' ? ($defenders->count() - $attackers->where('role', 'attaquant')->count()) : 1;
                $transfer = $score * $weight / $defenders->count() * ($me->role === 'defenseur' ? -1 : 1);
            }
            $transfer += 10 * ($game->miseres->where('user_id', $userId)->count() - $game->miseres->where('user_id', $other->user_id)->count());
            if (!isset($rivals[$other->user_id])) {
                $rivals[$other->user_id] = ['name' => $other->user->name, 'gained' => 0, 'lost' => 0];
            }
            $rivals[$other->user_id]['gained'] += max(0, $transfer);
            $rivals[$other->user_id]['lost'] += max(0, -$transfer);
        }
    }
}