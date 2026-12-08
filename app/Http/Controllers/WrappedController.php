<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\WrappedService;
use Illuminate\Http\Request;

class WrappedController extends Controller
{
    public function show(Request $request, WrappedService $wrappedService)
    {
        $validated = $request->validate(['year' => ['nullable', 'integer', 'min:1', 'max:9998']]);
        $year = (int) ($validated['year'] ?? WrappedService::seasonYear());
        $years = Game::query()->select('played_at')->get()
            ->map(fn ($game) => $game->played_at->year)
            ->push($year)->unique()->sortDesc()->values();
        $wrapped = $wrappedService->forYear($year, $request->user());

        return view('games.wrapped', array_merge($wrapped, compact('year', 'years')));
    }
}