<?php

use App\Http\Controllers\MessageController;
use App\Http\Middleware\EnsureRoutingApiToken;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/messages', [MessageController::class, 'store'])
        ->middleware([
            // Throttle first so token guessing is rate-limited.
            'throttle:10,1',
            EnsureRoutingApiToken::class,
        ]);
});
