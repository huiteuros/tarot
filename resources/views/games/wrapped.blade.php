<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Wrapped {{ $year }}</h2>
            <form action="{{ route('wrapped.show') }}" method="GET" class="flex items-center gap-2">
                <label for="year" class="text-sm font-medium text-gray-600">Année</label>
                <select id="year" name="year" class="border-gray-300 rounded-md text-sm" onchange="this.form.submit()">
                    @foreach($years as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="text-sm font-medium">Afficher</button></noscript>
            </form>
        </div>
    </x-slot>

    <div class="py-8 sm:py-12" x-data="{ slide: 1 }">
        <div class="max-w-2xl mx-auto space-y-8 px-4 sm:px-6" x-ref="slides">
            <div class="border-b border-gray-200 pb-6">
                <p class="text-sm font-semibold text-indigo-600">Du tarot, des copains, RIP sam, gg TT</p>
                <h1 class="mt-2 text-3xl font-bold text-gray-900">Wrapped du tarot</h1>
                <p class="mt-2 text-gray-600">Tout le monde le fait, nous aussi</p>
                <p class="mt-2 text-gray-600">{{ $games->count() }} {{ $games->count() > 1 ? 'parties jouées' : 'partie jouée' }} · {{ count($players) }} {{ count($players) > 1 ? 'joueurs' : 'joueur' }}</p>
            </div>

            @if($games->isEmpty())
                <div class="py-8 text-gray-600">Aucune partie enregistrée pour cette année.</div>
            @else
                <nav aria-label="Étapes du Wrapped" class="grid grid-cols-3 gap-1 border-b border-gray-200">
                    <button type="button" @click="slide = 1" :aria-current="slide === 1 ? 'step' : null" :class="slide === 1 ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500'" class="border-b-2 px-2 py-3 text-sm font-semibold">Votre année</button>
                    <button type="button" @click="slide = 2" :aria-current="slide === 2 ? 'step' : null" :class="slide === 2 ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500'" class="border-b-2 px-2 py-3 text-sm font-semibold">La table</button>
                    <button type="button" @click="slide = 3" :aria-current="slide === 3 ? 'step' : null" :class="slide === 3 ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500'" class="border-b-2 px-2 py-3 text-sm font-semibold">Récapitulatif</button>
                </nav>

                <section x-show="slide === 1" x-transition.opacity aria-labelledby="wrapped-personal">
                    <p class="text-sm font-semibold text-indigo-600 mb-2">01 / 03</p>
                    <h2 id="wrapped-personal" class="text-xl font-bold text-gray-900 mb-4">Votre année</h2>
                    @if(!$personal)
                        <p class="text-gray-600">Vous n'avez pas joué de partie cette année.</p>
                    @else
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-white border border-gray-200 rounded-lg p-4"><p class="text-sm text-gray-600">Parties</p><p class="mt-1 text-2xl font-bold">{{ $personal['games'] }}</p></div>
                            <div class="bg-white border border-gray-200 rounded-lg p-4"><p class="text-sm text-gray-600">Points gagnés</p><p class="mt-1 text-2xl font-bold text-green-700">+{{ number_format($personal['gained'], 0, ',', ' ') }}</p></div>
                            <div class="bg-white border border-gray-200 rounded-lg p-4"><p class="text-sm text-gray-600">Points perdus</p><p class="mt-1 text-2xl font-bold text-red-700">−{{ number_format($personal['lost'], 0, ',', ' ') }}</p></div>
                            <div class="bg-white border border-gray-200 rounded-lg p-4"><p class="text-sm text-gray-600">Bilan</p><p class="mt-1 text-2xl font-bold">{{ $personal['net'] > 0 ? '+' : '' }}{{ number_format($personal['net'], 0, ',', ' ') }}</p></div>
                        </div>
                        <div class="grid grid-cols-2 gap-4 mt-4">
                            <div class="bg-white border border-gray-200 rounded-lg p-4"><p class="text-sm text-gray-600">Plus longue série de victoires</p><p class="mt-1 text-2xl font-bold text-green-700">{{ $personal['best_win_streak'] }}</p></div>
                            <div class="bg-white border border-gray-200 rounded-lg p-4"><p class="text-sm text-gray-600">Plus longue série de défaites</p><p class="mt-1 text-2xl font-bold text-red-700">{{ $personal['best_loss_streak'] }}</p></div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                            <div class="bg-red-50 border border-red-100 rounded-lg p-5"><p class="text-sm font-medium text-red-800">Votre pire ennemi</p>@if($enemy)<p class="mt-1 text-xl font-bold text-gray-900">{{ $enemy['name'] }}</p><p class="text-sm text-gray-600">{{ number_format($enemy['lost'], 1, ',', ' ') }} points pris</p>@else<p class="mt-1 text-gray-600">Personne pour le moment.</p>@endif</div>
                            <div class="bg-green-50 border border-green-100 rounded-lg p-5"><p class="text-sm font-medium text-green-800">Votre victime favorite</p>@if($victim)<p class="mt-1 text-xl font-bold text-gray-900">{{ $victim['name'] }}</p><p class="text-sm text-gray-600">{{ number_format($victim['gained'], 1, ',', ' ') }} points pris</p>@else<p class="mt-1 text-gray-600">Personne pour le moment.</p>@endif</div>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-lg p-5 mt-4"><p class="text-sm font-medium text-indigo-700">Votre meilleur mate</p>@if($bestMates->isNotEmpty())<p class="mt-1 text-xl font-bold text-gray-900">{{ $bestMates->pluck('name')->implode(', ') }}</p><p class="text-sm text-gray-600">{{ number_format($bestMates->first()['points'], 0, ',', ' ') }} points gagnés ensemble</p>@else<p class="mt-1 text-gray-600">Personne pour le moment.</p>@endif</div>
                    @endif
                </section>

                <section x-show="slide === 2" x-transition.opacity aria-labelledby="wrapped-table">
                    <p class="text-sm font-semibold text-indigo-600 mb-2">02 / 03</p>
                    <h2 id="wrapped-table" class="text-xl font-bold text-gray-900 mb-4">Toute la table</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-white border border-gray-200 rounded-lg p-5"><p class="text-sm text-gray-600">Mois le plus joué</p><p class="mt-1 text-xl font-bold">{{ $months->filter(fn ($count) => $count === $bestMonthCount)->keys()->map(fn ($month) => \Carbon\Carbon::create($year, (int) $month, 1)->locale('fr')->translatedFormat('F'))->implode(', ') }}</p><p class="text-sm text-gray-600">{{ $bestMonthCount }} {{ $bestMonthCount > 1 ? 'parties' : 'partie' }}</p></div>
                        <div class="bg-white border border-gray-200 rounded-lg p-5"><p class="text-sm text-gray-600">Contrat le plus souvent chuté</p>@if($mostFailedCount)<p class="mt-1 text-xl font-bold">{{ $failedContracts->filter(fn ($count) => $count === $mostFailedCount)->keys()->map(fn ($contract) => ucfirst(str_replace('_', ' ', $contract)))->implode(', ') }}</p><p class="text-sm text-gray-600">{{ $mostFailedCount }} {{ $mostFailedCount > 1 ? 'chutes' : 'chute' }}</p>@else<p class="mt-1 text-gray-600">Aucun contrat chuté.</p>@endif</div>
                    </div>
                    @if(\App\Services\WrappedService::isSeason())
                    <h3 class="text-xl font-bold text-gray-900 mt-8 mb-1">Les récompenses</h3>
                    <p class="text-sm text-gray-600 mb-4">Tous les joueurs à égalité partagent leur badge.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($badges as $badge)
                            <div class="bg-white border border-gray-200 rounded-lg p-5">
                                <h3 class="font-semibold text-gray-900">{{ $badge['title'] }}</h3>
                                <p class="mt-3 text-lg font-bold text-indigo-700">{{ implode(', ', $badge['winners']) }}</p>
                                <p class="mt-1 text-sm text-gray-600">{{ number_format($badge['value'], $badge['unit'] === 'bouts par prise' ? 2 : 1, ',', ' ') }} {{ $badge['unit'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </section>

                <section x-show="slide === 3" x-transition.opacity aria-labelledby="wrapped-recap">
                    <p class="text-sm font-semibold text-indigo-600 mb-2">03 / 03</p>
                    <h2 id="wrapped-recap" class="text-xl font-bold text-gray-900 mb-4">Votre récapitulatif {{ $year }}</h2>
                    @if($personal)
                        <div class="border-t border-gray-200 divide-y divide-gray-200">
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Parties jouées</span><strong>{{ $personal['games'] }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Victoires</span><strong>{{ $personal['wins'] }} ({{ number_format($personal['win_rate'], 1, ',', ' ') }} %)</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Prises</span><strong>{{ $personal['takes'] }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Points gagnés / perdus</span><strong class="text-right">+{{ number_format($personal['gained'], 0, ',', ' ') }} / −{{ number_format($personal['lost'], 0, ',', ' ') }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Bilan</span><strong>{{ $personal['net'] > 0 ? '+' : '' }}{{ number_format($personal['net'], 0, ',', ' ') }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Séries de victoires / défaites</span><strong>{{ $personal['best_win_streak'] }} / {{ $personal['best_loss_streak'] }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Pire ennemi</span><strong class="text-right">{{ $enemy['name'] ?? 'Personne' }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Victime favorite</span><strong class="text-right">{{ $victim['name'] ?? 'Personne' }}</strong></div>
                            <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Meilleur mate</span><strong class="text-right">{{ $bestMates->isNotEmpty() ? $bestMates->pluck('name')->implode(', ') : 'Personne' }}</strong></div>
                        </div>
                    @else
                        <p class="text-gray-600">Vous n'avez pas joué de partie cette année.</p>
                    @endif
                    <h3 class="text-lg font-bold text-gray-900 mt-8 mb-3">Autour de la table</h3>
                    <div class="border-t border-gray-200 divide-y divide-gray-200">
                        <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Parties jouées</span><strong>{{ $games->count() }}</strong></div>
                        <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Joueurs</span><strong>{{ count($players) }}</strong></div>
                        <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Mois le plus joué</span><strong class="text-right">{{ $months->filter(fn ($count) => $count === $bestMonthCount)->keys()->map(fn ($month) => \Carbon\Carbon::create($year, (int) $month, 1)->locale('fr')->translatedFormat('F'))->implode(', ') }}</strong></div>
                        <div class="flex justify-between gap-4 py-3"><span class="text-gray-600">Contrat le plus souvent chuté</span><strong class="text-right">{{ $mostFailedCount ? $failedContracts->filter(fn ($count) => $count === $mostFailedCount)->keys()->map(fn ($contract) => ucfirst(str_replace('_', ' ', $contract)))->implode(', ') : 'Aucun' }}</strong></div>
                    </div>
                    <button type="button" class="mt-6 px-4 py-2 border border-gray-300 rounded-md text-sm font-semibold text-gray-700">Ne pas partager</button>
                </section>

                <div class="flex items-center justify-between gap-4 border-t border-gray-200 pt-5">
                    <button type="button" @click="slide = Math.max(1, slide - 1); $refs.slides.scrollIntoView({ behavior: 'smooth', block: 'start' })" :disabled="slide === 1" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-semibold text-gray-700 disabled:opacity-40">Précédent</button>
                    <span class="text-sm text-gray-500" aria-live="polite" x-text="slide + ' / 3'"></span>
                    <button type="button" @click="slide = Math.min(3, slide + 1); $refs.slides.scrollIntoView({ behavior: 'smooth', block: 'start' })" :disabled="slide === 3" class="px-4 py-2 bg-indigo-700 rounded-md text-sm font-semibold text-white disabled:opacity-40">Suivant</button>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>