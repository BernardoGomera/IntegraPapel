<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models;
class ArticuloController extends Controller {
public function index(Request $request) {
$f=$request->validate(['q'=>'nullable|string|max:150','tipo'=>'nullable|in:PRODUCTO,SERVICIO,COMBO']);
$q=Models\Articulo::with(['categoria','producto','servicio','combo','precios.tipoCliente']);
if (!empty($f['q'])) $q->where(fn($b)=>$b->where('nombre','like','%'.$f['q'].'%')->orWhere('codigo','like','%'.$f['q'].'%'));
if (!empty($f['tipo'])) $q->where('tipo',$f['tipo']);
return response()->json($q->orderBy('id_articulo')->paginate(20)); }
}
