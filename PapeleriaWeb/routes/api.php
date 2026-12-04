
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
require __DIR__.'/sincronizacion.php';
require __DIR__.'/sincronizacion_articulos.php';
require __DIR__.'/sincronizacion_operaciones.php';
require __DIR__.'/sincronizacion_seguridad.php';
Route::prefix('v1')->group(function () {

    Route::get('/estado', function () {
        return response()->json([
            'sistema' => 'IntegraPapel',
            'version' => '1.0',
            'estado' => 'disponible',
            'fecha' => now()->toIso8601String()
        ]);
    });

    Route::middleware(['auth:sanctum', \App\Http\Middleware\TokenSincronizacion::class, 'throttle:60,1'])->group(function () {

        Route::get('/conexion', function (Request $request) {

            $usuario = $request->user();

            abort_unless(
                $request->bearerToken()
                && $usuario->activo
                && $usuario->tokenCan('sincronizar'),
                403
            );

            return response()->json([
                'estado' => 'autenticado',
                'usuario' => $usuario->usuario,
                'id_sucursal' => $usuario->id_sucursal,
                'mensaje' => 'Conexion autorizada'
            ]);

        });

    });

});
