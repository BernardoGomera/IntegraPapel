<?php

use App\Http\Controllers\Api\SincronizacionCatalogosController;
use Illuminate\Support\Facades\Route;

Route::post('v1/sincronizacion/catalogos', SincronizacionCatalogosController::class)
    ->middleware(['auth:sanctum', \App\Http\Middleware\TokenSincronizacion::class, 'throttle:60,1']);
