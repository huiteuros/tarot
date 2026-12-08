<?php

namespace App\Services;

use App\Models\Title;
use App\Models\User;
use Carbon\Carbon;

class ChampionTitleService
{
    public function awardCompletedYears(): void
    {
        $awardedYears = Title::where('type', 'world_champion')->pluck('year')->all();

        for ($year = 2026; $year < now()->year; $year++) {
            if (in_array($year, $awardedYears)) {
                continue;
            }

            $cutoff = Carbon::create($year + 1, 1, 1)->startOfDay();
            $players = User::query()
                ->whereHas('gamePlayers.game', fn ($query) => $query->where('played_at', '<', $cutoff))
                ->withSum(['gamePlayers as points_after_cutoff' => fn ($query) => $query->whereHas('game', fn ($game) => $game->where('played_at', '>=', $cutoff))], 'score')
                ->orderBy('id')
                ->get();

            $champion = null;
            $championScore = null;
            foreach ($players as $player) {
                $score = $player->elo - ($player->points_after_cutoff ?? 0);
                if ($champion === null || $score > $championScore) {
                    $champion = $player;
                    $championScore = $score;
                }
            }

            if ($champion !== null) {
                Title::firstOrCreate(
                    ['type' => 'world_champion', 'year' => $year],
                    ['user_id' => $champion->id, 'score' => $championScore]
                );
            }
        }
    }
}