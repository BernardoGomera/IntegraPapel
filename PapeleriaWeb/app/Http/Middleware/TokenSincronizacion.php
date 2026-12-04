<?php
namespace App\Http\Middleware;

use App\Models\Usuario;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class TokenSincronizacion
{
    public function handle(Request $request, Closure $next)
    {
        $tiendas = DB::table('Papelerias')->select('activo')->limit(2)->get();
        abort_unless($tiendas->count() === 1 && (bool)$tiendas->first()->activo, 503, 'Instalacion no disponible.');
        $u = $request->user();
        abort_unless($u instanceof Usuario && $u->activo && $request->bearerToken()
            && $u->currentAccessToken() instanceof PersonalAccessToken, 403);
        $seguridad = $request->is('api/v1/sincronizacion/roles', 'api/v1/sincronizacion/usuarios');
        abort_unless($u->tokenCan($seguridad ? 'sincronizar-seguridad' : 'sincronizar'), 403);
        abort_unless(DB::table('Sucursales as s')
            ->join('Papelerias as p', 'p.id_papeleria', '=', 's.id_papeleria')
            ->where('s.id_sucursal', $u->id_sucursal)->where('s.activo', 1)->where('p.activo', 1)->exists(), 403);
        return $next($request);
    }
}
