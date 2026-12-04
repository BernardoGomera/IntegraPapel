<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AccesoController;
use App\Http\Middleware\SoloPrototipoLocal;
use App\Http\Middleware\PermisoConsulta;
Route::middleware([SoloPrototipoLocal::class, \App\Http\Middleware\PapeleriaUnica::class, \App\Http\Middleware\InterfazPrototipo::class])->group(function () {
    Route::get('/login',[AccesoController::class,'formulario'])->middleware('guest')->name('login');
    Route::post('/login',[AccesoController::class,'entrar'])->middleware(['guest','throttle:5,1'])->name('login.entrar');
    Route::post('/logout',[AccesoController::class,'salir'])->middleware('auth')->name('logout');
    Route::get('/home',fn()=>redirect()->route('prototipo.inicio'))->middleware('auth')->name('home');
    Route::prefix('prototipo')->group(function () {
        Route::get('/catalogo', function (\Illuminate\Http\Request $request) {
            $tipos = ['PRODUCTO' => 'productos', 'SERVICIO' => 'servicios', 'COMBO' => 'promociones'];
            $tipo = $request->query('tipo');
            if (is_string($tipo) && isset($tipos[$tipo])) {
                $params = ['tipo' => $tipos[$tipo]];
                $buscar = $request->query('buscar');
                if (is_string($buscar) && $buscar !== '') $params['buscar'] = $buscar;
                return redirect()->route('papelia.listado', $params);
            }
            return redirect()->route('papelia.inicio');
        })->name('prototipo.catalogo');
        Route::middleware(['auth', \App\Http\Middleware\SucursalActiva::class])->group(function () {
            Route::get('/inicio',[AccesoController::class,'inicio'])->name('prototipo.inicio');
            Route::get('/dashboard',[Admin\DashboardController::class,'index'])->middleware(PermisoConsulta::class.':ver.dashboard')->name('prototipo.dashboard');
            Route::get('/articulos',[Admin\ArticuloController::class,'index'])->middleware(PermisoConsulta::class.':ver.articulos')->name('prototipo.articulos');
            Route::get('/inventario',[Admin\InventarioController::class,'index'])->middleware(PermisoConsulta::class.':ver.inventario')->name('prototipo.inventario');
            Route::get('/ventas',[Admin\VentaController::class,'index'])->middleware(PermisoConsulta::class.':ver.ventas')->name('prototipo.ventas');
            Route::get('/compras',[Admin\CompraController::class,'index'])->middleware(PermisoConsulta::class.':ver.compras')->name('prototipo.compras');
            Route::get('/rentabilidad',[Admin\RentabilidadController::class,'index'])->middleware(PermisoConsulta::class.':ver.rentabilidad')->name('prototipo.rentabilidad');
            Route::get('/usuarios',[Admin\UsuarioController::class,'index'])->middleware(PermisoConsulta::class.':ver.usuarios')->name('prototipo.usuarios');
            Route::get('/sincronizacion',[Admin\SincronizacionController::class,'index'])->middleware(PermisoConsulta::class.':ver.sincronizacion')->name('prototipo.sincronizacion');
        });
    });
});
