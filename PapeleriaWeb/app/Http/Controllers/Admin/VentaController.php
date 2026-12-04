<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models;
class VentaController extends Controller {
public function index(Request $request) { $f=$request->validate(['q'=>'nullable|string|max:150','desde'=>'nullable|date_format:Y-m-d','hasta'=>'nullable|date_format:Y-m-d','estado'=>'nullable|in:BORRADOR,CONFIRMADA,ANULADA','sucursal'=>'nullable|integer|min:1']);
 $q=Models\Venta::with(['cliente', 'usuario', 'sucursal', 'detallesVenta.articulo', 'pagosVenta.metodoPago'])->where('id_sucursal',$request->user()->id_sucursal);
 if (!empty($f['q'])) $q->where('numero_comprobante','like','%'.$f['q'].'%');
 if (!empty($f['desde'])) $q->whereDate('fecha','>=',$f['desde']);
 if (!empty($f['hasta'])) $q->whereDate('fecha','<=',$f['hasta']);
 if (!empty($f['estado'])) $q->where('estado',$f['estado']);
 if (!empty($f['sucursal'])) $q->where('id_sucursal',$f['sucursal']);
 return response()->json($q->orderByDesc('id_venta')->paginate(20)); }
}
