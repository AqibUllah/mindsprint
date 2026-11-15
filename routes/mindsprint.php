<?php

use App\Http\Controllers\GameSessionController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/puzzles/{puzzle:slug}/start', [GameSessionController::class, 'start'])
    ->middleware('throttle:10,1')
    ->name('mindsprint.start');

Route::get('/play/{gameSession}', [GameSessionController::class, 'show'])->name('mindsprint.play');
Route::post('/play/{gameSession}/guess', [GameSessionController::class, 'guess'])
    ->middleware('throttle:20,1')
    ->name('mindsprint.guess');
Route::post('/play/{gameSession}/expire', [GameSessionController::class, 'expire'])->name('mindsprint.expire');
Route::post('/play/{gameSession}/claim', [GameSessionController::class, 'claim'])
    ->middleware('throttle:5,1')
    ->name('mindsprint.claim');
