<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\CourtTypeController;
use App\Http\Controllers\OpenGameController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\TournamentMatchController;
use Illuminate\Support\Facades\Route;

// Публичная главная: каталог площадок
Route::get('/', [CourtController::class, 'catalog'])->name('home');
Route::get('/tournaments', [TournamentController::class, 'index'])->name('tournaments.index');

// Только для гостей (вошедших перенаправит на главную)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Только для вошедших
Route::middleware('auth')->group(function () {
    Route::get('/open-games', [OpenGameController::class, 'index'])->name('open-games.index');
    Route::put('/bookings/{booking}/recruitment', [OpenGameController::class, 'open'])->name('open-games.open');
    Route::post('/open-games/{booking}/participants', [OpenGameController::class, 'join'])->name('open-games.join');
    Route::delete('/open-games/{booking}/participants', [OpenGameController::class, 'leave'])->name('open-games.leave');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // resource создаёт 7 маршрутов CRUD; except('show') убирает ненужный
    Route::resource('bookings', BookingController::class)->except('show');

    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
        ->middleware('role:admin,manager')
        ->name('bookings.status');

    Route::patch('/bookings/{booking}/referee', [BookingController::class, 'updateReferee'])
        ->middleware('role:admin,manager')
        ->name('bookings.referee');

    Route::post('/tournaments/{tournament}/teams', [TournamentController::class, 'registerTeam'])->name('tournaments.teams.store');
});

// manager и admin: создавать и редактировать (без удаления)
Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/tournaments/create', [TournamentController::class, 'create'])->name('tournaments.create');
    Route::post('/tournaments', [TournamentController::class, 'store'])->name('tournaments.store');
    Route::patch('/tournaments/{tournament}/registration', [TournamentController::class, 'closeRegistration'])->name('tournaments.registration.close');
    Route::post('/tournaments/{tournament}/matches', [TournamentMatchController::class, 'store'])->name('tournaments.matches.store');
    Route::patch('/tournaments/{tournament}/matches/{match}/score', [TournamentMatchController::class, 'updateScore'])
        ->scopeBindings()
        ->name('tournaments.matches.score');

    Route::resource('types', CourtTypeController::class)->except(['show', 'destroy']);
    Route::resource('courts', CourtController::class)->except(['show', 'destroy']);
});

Route::get('/tournaments/{tournament}', [TournamentController::class, 'show'])->name('tournaments.show');

// только admin: удаление
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::delete('/types/{type}', [CourtTypeController::class, 'destroy'])->name('types.destroy');
    Route::delete('/courts/{court}', [CourtController::class, 'destroy'])->name('courts.destroy');
});
