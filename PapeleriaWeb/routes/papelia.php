<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Publico\PapeliaController;
Route::middleware([\App\Http\Middleware\SoloPrototipoLocal::class, \App\Http\Middleware\PapeleriaUnica::class])->prefix('papelia')->name('papelia.')->group(function(){
 Route::get('/',[PapeliaController::class,'inicio'])->name('inicio');
 Route::get('/contacto',[PapeliaController::class,'contacto'])->name('contacto');
 Route::get('/articulo/{id}',[PapeliaController::class,'detalle'])->whereNumber('id')->name('detalle');
 Route::get('/{tipo}',[PapeliaController::class,'listado'])->whereIn('tipo',['productos','servicios','promociones'])->name('listado');
});
