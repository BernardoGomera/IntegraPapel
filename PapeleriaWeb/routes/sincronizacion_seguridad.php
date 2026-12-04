<?php
use App\Http\Controllers\Api\SincronizacionSeguridadController;
use Illuminate\Support\Facades\Route;
Route::prefix('v1/sincronizacion')->middleware(['auth:sanctum', \App\Http\Middleware\TokenSincronizacion::class,'throttle:60,1'])->group(function () {
    Route::post('roles',[SincronizacionSeguridadController::class,'roles']);
    Route::post('usuarios',[SincronizacionSeguridadController::class,'usuarios']);
});
