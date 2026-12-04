<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PapeleriaUnica {
    public function handle(Request $request, Closure $next) {
        // El esquema actual contiene catalogos globales: nunca mezclar negocios.
        $tiendas = DB::table('Papelerias')->select('activo')->limit(2)->get();
        abort_unless($tiendas->count() === 1 && (bool)$tiendas->first()->activo, 503, 'Instalacion no disponible.');
        return $next($request);
    }
}
