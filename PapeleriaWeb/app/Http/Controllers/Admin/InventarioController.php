<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models;
class InventarioController extends Controller {
public function index(Request $request) {
$f=$request->validate(['q'=>'nullable|string|max:150','sucursal'=>'nullable|integer|min:1','bajo'=>'nullable|in:1']);
$q=DB::table('vw_Inventario as i')->join('Productos as p','p.id_articulo','=','i.id_producto')->join('Sucursales as s','s.id_sucursal','=','i.id_sucursal')->where('i.id_sucursal',$request->user()->id_sucursal)->select('i.*','p.stock_minimo','s.nombre as sucursal_nombre');
if (!empty($f['q'])) $q->where('i.nombre','like','%'.$f['q'].'%');
if (!empty($f['sucursal'])) $q->where('i.id_sucursal',$f['sucursal']);
if (!empty($f['bajo'])) $q->whereColumn('i.existencia','<=','p.stock_minimo');
return response()->json($q->orderBy('i.id_sucursal')->orderBy('i.id_producto')->paginate(20)); }
}
