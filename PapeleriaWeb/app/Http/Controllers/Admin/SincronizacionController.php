<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SincronizacionController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'entidad'=>'nullable|string|max:80', 'uuid'=>'nullable|uuid',
            'desde'=>'nullable|date_format:Y-m-d', 'hasta'=>'nullable|date_format:Y-m-d'.($request->filled('desde')?'|after_or_equal:desde':''),
        ]);
        $sucursal = (int)$request->user()->id_sucursal;
        $base = DB::table('RecepcionesSincronizacion')->where('id_sucursal', $sucursal);
        $resumen = [
            'total'=>(clone $base)->count(),
            'hoy'=>(clone $base)->whereDate('fecha_recepcion', now()->toDateString())->count(),
            'ultima'=>(clone $base)->max('fecha_recepcion'),
            'mapeos'=>DB::table('MapeoSincronizacion')->where('id_sucursal',$sucursal)->count(),
        ];
        $entidades = (clone $base)->distinct()->orderBy('entidad')->pluck('entidad');
        $q = clone $base;
        if (!empty($f['entidad'])) $q->where('entidad',$f['entidad']);
        if (!empty($f['uuid'])) $q->where('id_operacion',strtolower($f['uuid']));
        if (!empty($f['desde'])) $q->where('fecha_recepcion','>=',$f['desde'].' 00:00:00');
        if (!empty($f['hasta'])) $q->where('fecha_recepcion','<',\Illuminate\Support\Carbon::parse($f['hasta'])->addDay()->toDateString().' 00:00:00');
        $registros = $q->select('id_recepcion','id_operacion','entidad','version_origen','fecha_recepcion')
            ->orderByDesc('id_recepcion')->paginate(25)->withQueryString();
        $nombre = DB::table('Sucursales')->where('id_sucursal',$sucursal)->value('nombre');
        if ($request->expectsJson() || $request->boolean('json')) {
            return response()->json(['resumen'=>$resumen,'sucursal'=>$nombre,'registros'=>$registros]);
        }
        return view('ui.sincronizacion',compact('resumen','entidades','registros','nombre'));
    }
}
