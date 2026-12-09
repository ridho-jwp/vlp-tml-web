<?php

use App\Http\Controllers\Api\C_ApiAccount;
use App\Http\Controllers\Api\C_ApiAuth;
use App\Http\Controllers\Api\C_ApiDashboard;
use App\Http\Controllers\Api\C_ApiSjHrcReceipt;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', static fn () => response()->json(['status' => 'ok']));

    Route::post('/login', [C_ApiAuth::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [C_ApiAuth::class, 'me']);
        Route::post('/logout', [C_ApiAuth::class, 'logout']);

        Route::put('/account/profile', [C_ApiAccount::class, 'updateProfile']);
        Route::put('/account/password', [C_ApiAccount::class, 'updatePassword']);

        Route::get('/dashboard', [C_ApiDashboard::class, 'index'])
            ->middleware('permission:dashboard');

        Route::middleware('permission:input-penerimaan-sj-hrc-tml')->prefix('sj-hrc')->group(function () {
            Route::get('/suppliers', [C_ApiSjHrcReceipt::class, 'suppliers']);
            Route::get('/', [C_ApiSjHrcReceipt::class, 'index']);
            Route::post('/', [C_ApiSjHrcReceipt::class, 'store']);
            Route::get('/{receipt}', [C_ApiSjHrcReceipt::class, 'show']);
            Route::put('/{receipt}', [C_ApiSjHrcReceipt::class, 'update']);
            Route::delete('/{receipt}', [C_ApiSjHrcReceipt::class, 'destroy']);
            Route::get('/images/{image}/chunk', [C_ApiSjHrcReceipt::class, 'imageChunk']);
            Route::get('/images/{image}', [C_ApiSjHrcReceipt::class, 'image']);
        });
    });
});
