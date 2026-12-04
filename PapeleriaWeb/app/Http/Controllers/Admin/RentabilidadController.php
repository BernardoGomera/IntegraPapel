<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models;
class RentabilidadController extends Controller {
public function index(Request $request) {
$f=$request->validate(['desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d','sucursal'=>'nullable|integer|min:1']);
$q=Models\RentabilidadVenta::query()->where('id_sucursal',$request->user()->id_sucursal);
if (!empty($f['desde'])) $q->whereDate('fecha','>=',$f['desde']);
if (!empty($f['hasta'])) $q->whereDate('fecha','<=',$f['hasta']);
if (!empty($f['sucursal'])) $q->where('id_sucursal',$f['sucursal']);
$data=(clone $q)->orderByDesc('id_venta')->paginate(20)->toArray();
$data['resumen']=[]; foreach (['ingresos','costo','ganancia_bruta'] as $col) $data['resumen'][$col]=(clone $q)->reorder()->sum($col);
return response()->json($data); }
}
