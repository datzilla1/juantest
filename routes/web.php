<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\PlayerSearchController;
use App\Http\Controllers\AdminTournamentController;
use App\Http\Controllers\PublicProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    $tournament = Schema::hasTable('tournaments') ? \App\Models\Tournament::where('status', '!=', 'finished')->with(['registrations.user', 'matches.playerOne', 'matches.playerTwo'])->latest('starts_at')->first() : null;
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'tournament' => $tournament,
    ]);
});

Route::get('/inicio', function () {
    $tournament = \App\Models\Tournament::where('status', '!=', 'finished')->with(['registrations.user', 'matches.playerOne', 'matches.playerTwo', 'matches.moderator'])->latest('starts_at')->first();
    return Inertia::render('Dashboard', ['tournament' => $tournament]);
})->middleware(['auth'])->name('dashboard');

Route::get('/dashboard', fn () => redirect()->route('dashboard'))->middleware(['auth']);

Route::get('/torneos', [TournamentController::class, 'index'])->name('tournaments.index');
Route::get('/torneos/{tournament}', [TournamentController::class, 'show'])->name('tournaments.show');
Route::get('/directo', fn () => Inertia::render('Live'))->name('live');
Route::get('/reglas', fn () => Inertia::render('Rules'))->name('rules');
Route::get('/jugadores/{user}', [PublicProfileController::class, 'show'])->name('players.show');
Route::get('/moderacion/{tournament}', [AdminTournamentController::class, 'show'])->middleware(['auth', 'staff'])->name('moderation.tournaments.show');
Route::get('/api/jugadores', PlayerSearchController::class)->middleware('auth')->name('players.search');
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminTournamentController::class, 'index'])->name('dashboard');
    Route::post('/torneos', [AdminTournamentController::class, 'store'])->name('tournaments.store');
    Route::get('/torneos/{tournament}', [AdminTournamentController::class, 'show'])->name('tournaments.show');
    Route::get('/torneos/{tournament}/gestion', [AdminTournamentController::class, 'manage'])->name('tournaments.manage');
    Route::patch('/torneos/{tournament}', [AdminTournamentController::class, 'update'])->name('tournaments.update');
    Route::delete('/torneos/{tournament}', [AdminTournamentController::class, 'destroy'])->name('tournaments.destroy');
    Route::patch('/usuarios/{user}/rol', [AdminTournamentController::class, 'updateUserRole'])->name('users.role');
    Route::post('/moderadores', [AdminTournamentController::class, 'storeModerator'])->name('moderators.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/torneos/{tournament}/inscripcion', [TournamentController::class, 'register'])->name('tournaments.register');
    Route::post('/torneos/{tournament}/check-in', [TournamentController::class, 'checkIn'])->name('tournaments.check-in');
    Route::post('/torneos/{tournament}/bracket', [TournamentController::class, 'generateBracket'])->name('tournaments.bracket');
    Route::patch('/partidas/{match}', [MatchController::class, 'update'])->name('matches.update');
    Route::post('/partidas/{match}/reemplazo', [MatchController::class, 'replacePlayer'])->middleware('staff')->name('matches.replace');
    Route::patch('/partidas/{match}/moderador', [MatchController::class, 'assignModerator'])->middleware('admin')->name('matches.moderator');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
