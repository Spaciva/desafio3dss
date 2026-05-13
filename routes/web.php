<?php

use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'index']);
Route::post('/guess', [GameController::class, 'makeGuess']);
Route::post('/reset', [GameController::class, 'reset']);
Route::get('/ranking', [GameController::class, 'ranking']);
