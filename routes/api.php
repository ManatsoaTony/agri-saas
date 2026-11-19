<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ConsumptionController;
use App\Http\Controllers\Api\IntrantController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [ApiAuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/intrants', [IntrantController::class, 'index']);
    Route::get('/intrants/{intrant}', [IntrantController::class, 'show']);
    Route::post('/intrants', [IntrantController::class, 'store']);
    Route::post('/campaigns/{campaign}/consume', [ConsumptionController::class, 'store']);
});
