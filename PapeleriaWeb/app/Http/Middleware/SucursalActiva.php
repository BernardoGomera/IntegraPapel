<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
class SucursalActiva {
    public function handle(Request $request, Closure $next) {
        $u = $request->user();
        if (!$u || !$u->activo || !DB::table('Sucursales as s')->join('Papelerias as p','p.id_papeleria','=','s.id_papeleria')->where('s.id_sucursal',$u->id_sucursal)->where('s.activo',1)->where('p.activo',1)->exists()) {
            Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); abort(403);
        }
        return $next($request);
    }
}
