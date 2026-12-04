<?php
use App\Http\Controllers\Api\SincronizacionArticulosController;
use Illuminate\Support\Facades\Route;
Route::prefix('v1/sincronizacion')->middleware(['auth:sanctum', \App\Http\Middleware\TokenSincronizacion::class,'throttle:60,1'])->group(function () {
    Route::post('articulos',[SincronizacionArticulosController::class,'articulos']);
    Route::post('precios',[SincronizacionArticulosController::class,'precios']);
    Route::post('combos',[SincronizacionArticulosController::class,'combos']);
    Route::post('insumos',[SincronizacionArticulosController::class,'insumos']);
});
