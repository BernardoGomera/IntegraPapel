<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
class PermisoConsulta
{
    public function handle(Request $request, Closure $next, string $codigo) {
        $u = $request->user();
        if (!$u || !$u->activo) { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); abort(403); }
        $id = DB::table('Permisos')->where('codigo',$codigo)->value('id_permiso');
        abort_if($id === null,403);
        $individual = DB::table('UsuariosPermisos')->where('id_usuario',$u->id_usuario)->where('id_permiso',$id)->value('permitido');
        $permitido = $individual !== null ? (bool)$individual : DB::table('RolesPermisos')->where('id_rol',$u->id_rol)->where('id_permiso',$id)->exists();
        abort_unless($permitido,403);
        return $next($request);
    }
}
