<?php

use App\Http\Controllers\Api\RouteController;
use Illuminate\Support\Facades\Route;

Route::prefix('routes')->group(function () {
    Route::post('/calculate', [RouteController::class, 'calculate']);
    Route::get('/',           [RouteController::class, 'index']);
    Route::get('/{route}',    [RouteController::class, 'show']);
    Route::delete('/{route}', [RouteController::class, 'destroy']);
});