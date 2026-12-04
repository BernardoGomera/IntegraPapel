<?php
use App\Http\Controllers\Api\SincronizacionOperacionesController;
use Illuminate\Support\Facades\Route;
Route::prefix('v1/sincronizacion')->middleware(['auth:sanctum', \App\Http\Middleware\TokenSincronizacion::class,'throttle:60,1'])->group(function () {
    foreach (['clientes','proveedores','compras','ventas','pagos','movimientos'] as $entidad) {
        Route::post($entidad,[SincronizacionOperacionesController::class,$entidad]);
    }
});
