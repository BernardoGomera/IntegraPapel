<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $s = $request->user()->id_sucursal;
        return response()->json([
            'tendencia' => DB::table('vw_RentabilidadVentas')->where('id_sucursal',$s)->selectRaw('DATE(fecha) as dia, SUM(ingresos) as ingresos, SUM(costo) as costos')->where('fecha','>=',now()->subDays(29)->startOfDay())->groupByRaw('DATE(fecha)')->orderBy('dia')->get(),
            'stock_bajo' => DB::table('vw_Inventario as i')->where('i.id_sucursal',$s)->join('Productos as p','p.id_articulo','=','i.id_producto')->whereColumn('i.existencia','<=','p.stock_minimo')->count(),
            'articulos_activos' => DB::table('Articulos')->where('activo', true)->count(),
            'ventas_confirmadas' => DB::table('Ventas')->where('id_sucursal',$s)->where('estado', 'CONFIRMADA')->count(),
            'ingresos' => DB::table('vw_RentabilidadVentas')->where('id_sucursal',$s)->sum('ingresos'),
            'costos' => DB::table('vw_RentabilidadVentas')->where('id_sucursal',$s)->sum('costo'),
            'ganancia_bruta' => DB::table('vw_RentabilidadVentas')->where('id_sucursal',$s)->sum('ganancia_bruta'),
            'compras_confirmadas' => DB::table('Compras')->where('id_sucursal',$s)->where('estado', 'CONFIRMADA')->count(),
        ]);
    }
}
