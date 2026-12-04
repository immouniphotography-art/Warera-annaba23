<?php

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DataStatusController;
use App\Http\Controllers\Api\V1\PlayerController;
use Illuminate\Support\Facades\Route;

// throttle:60,1 = 60 طلباً في الدقيقة لكل عنوان IP. عدّل الرقم حسب حاجتك.
Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/dashboard', DashboardController::class);
    Route::get('/players', [PlayerController::class, 'index']);
    Route::get('/players/{playerId}', [PlayerController::class, 'show']);
    Route::get('/players/{playerId}/history', [PlayerController::class, 'history']);
    Route::get('/data-status', DataStatusController::class);
});
