<?php

use App\Http\Controllers\Api\V1\AuthController as V1AuthController;
use App\Http\Controllers\Api\V1\OrderController as V1OrderController;
use App\Http\Controllers\Api\V1\PaymentController as V1PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [V1AuthController::class, 'register']);
        Route::post('/login', [V1AuthController::class, 'login']);

        Route::middleware('jwt.auth')->group(function (): void {
            Route::post('/logout', [V1AuthController::class, 'logout']);
            Route::get('/me', [V1AuthController::class, 'me']);
        });
    });

    Route::middleware('jwt.auth')->group(function (): void {
        Route::apiResource('orders', V1OrderController::class);
        Route::get('orders/{order}/payments', [V1PaymentController::class, 'indexForOrder']);
        Route::post('orders/{order}/payments', [V1PaymentController::class, 'store']);
        Route::get('payments', [V1PaymentController::class, 'index']);
    });
});
