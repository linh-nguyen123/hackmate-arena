<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameplayController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/leaderboard', [RoomController::class, 'leaderboard']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/rooms', [RoomController::class, 'store']);
    Route::post('/rooms/join', [RoomController::class, 'join']);
    Route::post('/rooms/{code}/start', [RoomController::class, 'start']);
    Route::get('/rooms/{code}/state', [RoomController::class, 'state']);
    Route::post('/rooms/{code}/messages', [RoomController::class, 'sendMessage']);

    Route::post('/rooms/{code}/challenges/{challenge}/submit', [GameplayController::class, 'submit']);
    Route::post('/rooms/{code}/challenges/{challenge}/hint', [GameplayController::class, 'unlockHint']);
});
