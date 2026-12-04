<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models;
class UsuarioController extends Controller {
public function index(Request $request) {
$f=$request->validate(['q'=>'nullable|string|max:150']);
$q=Models\Usuario::select('id_usuario','id_sucursal','id_rol','nombre','usuario','activo')->with(['rol','sucursal','rol.permisos','permisos'])->where('id_sucursal',$request->user()->id_sucursal);
if (!empty($f['q'])) $q->where(fn($b)=>$b->where('nombre','like','%'.$f['q'].'%')->orWhere('usuario','like','%'.$f['q'].'%'));
return response()->json($q->orderBy('id_usuario')->paginate(20)); }
}
