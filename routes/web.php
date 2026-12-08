<?php

use App\Http\Controllers\GameController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WrappedController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('games.leaderboard');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Routes pour les parties de tarot
    Route::get('/games', [GameController::class, 'index'])->name('games.index');
    Route::get('/games/create', [GameController::class, 'create'])->name('games.create');
    Route::post('/games', [GameController::class, 'store'])->name('games.store');
    Route::get('/games/{game}', [GameController::class, 'show'])->name('games.show');
    Route::get('/games/{game}/edit', [GameController::class, 'edit'])->name('games.edit');
    Route::put('/games/{game}', [GameController::class, 'update'])->name('games.update');
    
    // Route pour les statistiques personnelles
    Route::get('/stats', [GameController::class, 'stats'])->name('games.stats');
    Route::get('/wrapped', [WrappedController::class, 'show'])->name('wrapped.show');
    
    // Routes admin pour la gestion des utilisateurs
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class);
    });
});

// Route publique pour le classement
Route::get('/leaderboard', [GameController::class, 'leaderboard'])->name('games.leaderboard');

// Route publique pour les stats d'un joueur
Route::get('/stats/{user}', [GameController::class, 'userStats'])->name('games.user-stats');

// Route publique pour les règles du jeu
Route::get('/regles', function () {
    return view('rules');
})->name('rules');

require __DIR__.'/auth.php';
