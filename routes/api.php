<?php

use App\Http\Controllers\Api\SyncAuthController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\SyncTokenAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('sync')->group(function () {
    Route::get('/ping', [SyncAuthController::class, 'ping'])->name('api.sync.ping');
    Route::get('/auth/pin-users', [SyncAuthController::class, 'pinUsers'])->name('api.sync.pinUsers');
    Route::post('/auth/login', [SyncAuthController::class, 'login'])->name('api.sync.login');

    Route::middleware(SyncTokenAuth::class)->group(function () {
        Route::post('/auth/logout', [SyncAuthController::class, 'logout'])->name('api.sync.logout');
        Route::post('/push', [SyncController::class, 'push'])->name('api.sync.push');
        Route::get('/pull', [SyncController::class, 'pull'])->name('api.sync.pull');
    });
});
