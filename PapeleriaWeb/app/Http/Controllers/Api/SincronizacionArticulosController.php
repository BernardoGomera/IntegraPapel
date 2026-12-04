<?php
namespace App\Http\Controllers\Api;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

class SincronizacionArticulosController
{
    public function articulos(Request $r) { return $this->recibir($r, 'articulos'); }
    public function precios(Request $r) { return $this->recibir($r, 'precios'); }
    public function combos(Request $r) { return $this->recibir($r, 'detalles_combo'); }
    public function insumos(Request $r) { return $this->recibir($r, 'insumos_servicio'); }

    private function recibir(Request $r, string $entidad)
    {
        $u = $r->user();
        abort_unless($u instanceof Usuario && $u->activo && $u->currentAccessToken() instanceof PersonalAccessToken && $u->tokenCan('sincronizar'), 403);
        $v = $r->validate([
            'id_operacion'=>'required|uuid', 'operacion'=>'required|in:CREAR,ACTUALIZAR',
            'id_origen'=>'required|integer|min:1|max:2147483647',
            'version_origen'=>'required|integer|min:1|max:2147483647', 'datos'=>'required|array',
        ]);
        $s = (int)$u->id_sucursal; $o = (int)$v['id_origen']; $ver = (int)$v['version_origen'];
        $uuid = strtolower($v['id_operacion']); $d = $v['datos'];
        $hash = hash('sha256', json_encode([$s,$entidad,$v['operacion'],$o,$ver,$this->ordenar($d)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        return DB::transaction(function () use ($s,$o,$ver,$uuid,$d,$hash,$v,$entidad) {
            $suc = DB::table('Sucursales')->where('id_sucursal',$s)->lockForUpdate()->first();
            abort_unless($suc && $suc->activo && DB::table('Papelerias')->where('id_papeleria',$suc->id_papeleria)->where('activo',1)->exists(),403);
            $q = $this->mapeo($s,$entidad,$o); $m = (clone $q)->first();
            $rec = DB::table('RecepcionesSincronizacion')->where('id_operacion',$uuid)->first();
            if ($rec) {
                abort_unless((int)$rec->id_sucursal === $s && hash_equals($rec->hash_contenido,$hash) && $m,409,'UUID reutilizado.');
                return response()->json(['estado'=>'duplicado','id_operacion'=>$uuid,'id_destino'=>(int)$m->id_destino,'version_origen'=>$ver]);
            }
            $crear = $v['operacion'] === 'CREAR';
            abort_unless($crear ? !$m : ($m && $ver > (int)$m->version_origen),409,'Operacion incompatible o version no superior.');
            $id = $m ? (int)$m->id_destino : null;
            $dest = match($entidad) {
                'articulos' => $this->guardarArticulo($s,$id,$d),
                'precios' => $this->guardarPrecio($s,$id,$d),
                'detalles_combo' => $this->guardarLista($s,$o,$id,$d,false),
                'insumos_servicio' => $this->guardarLista($s,$o,$id,$d,true),
            };
            if ($crear) DB::table('MapeoSincronizacion')->insert(['id_sucursal'=>$s,'entidad'=>$entidad,'id_origen'=>$o,'id_destino'=>$dest,'version_origen'=>$ver]);
            else $q->update(['version_origen'=>$ver]);
            DB::table('RecepcionesSincronizacion')->insert(['id_operacion'=>$uuid,'id_sucursal'=>$s,'entidad'=>$entidad,'version_origen'=>$ver,'hash_contenido'=>$hash]);
            return response()->json(['estado'=>'recibido','id_operacion'=>$uuid,'id_destino'=>$dest,'version_origen'=>$ver],$crear?201:200);
        },3);
    }
    private function ordenar(array $a): array {
        if (!array_is_list($a)) ksort($a);
        foreach ($a as &$v) if (is_array($v)) $v = $this->ordenar($v);
        return $a;
    }
    private function mapeo(int $s,string $e,int $o) {
        return DB::table('MapeoSincronizacion')->where('id_sucursal',$s)->where('entidad',$e)->where('id_origen',$o);
    }
    private function destino(int $s,string $e,int $o): int {
        $m=$this->mapeo($s,$e,$o)->first();
        abort_unless($m,409,"Dependencia sin sincronizar: $e / $o");
        return (int)$m->id_destino;
    }
    private function validar(array $d,array $r): array { return Validator::make($d,$r)->validate(); }
    private function guardarArticulo(int $s,?int $id,array $d): int {
        $a=$this->validar($d,[
            'id_categoria_origen'=>'required|integer|min:1|max:2147483647', 'codigo'=>'required|string|max:50', 'nombre'=>'required|string|max:150',
            'descripcion'=>'present|nullable|string|max:500','tipo'=>'required|in:PRODUCTO,SERVICIO,COMBO','activo'=>'required|boolean',
            'producto'=>'required_if:tipo,PRODUCTO|prohibited_unless:tipo,PRODUCTO|array',
            'combo'=>'required_if:tipo,COMBO|prohibited_unless:tipo,COMBO|array',
        ]);
        $row=['id_categoria'=>$this->destino($s,'categorias',(int)$a['id_categoria_origen']), 'codigo'=>$a['codigo'],'nombre'=>$a['nombre'],'descripcion'=>$a['descripcion'],'tipo'=>$a['tipo'],'activo'=>(bool)$a['activo']];
        $codigo=DB::table('Articulos')->where('codigo',$a['codigo']);
        if ($id !== null) $codigo->where('id_articulo','<>',$id);
        abort_if($codigo->exists(),409,'Codigo de articulo ocupado; no se sobrescribe.');
        if ($id === null) $id=(int)DB::table('Articulos')->insertGetId($row,'id_articulo');
        else {
            $prev=DB::table('Articulos')->where('id_articulo',$id)->first();
            abort_unless($prev && $prev->tipo === $a['tipo'],409,'Articulo ausente o cambio de subtipo no permitido.');
            DB::table('Articulos')->where('id_articulo',$id)->update($row);
        }
        if ($a['tipo']==='PRODUCTO') {
            $p=$this->validar($a['producto'],['id_unidad_origen'=>'required|integer|min:1|max:2147483647','codigo_barra'=>'present|nullable|string|max:50','stock_minimo'=>'required|numeric|min:0|max:999999999999.999999|decimal:0,6','es_insumo'=>'required|boolean','es_vendible'=>'required|boolean']);
            DB::table('Productos')->updateOrInsert(['id_articulo'=>$id],['id_unidad_base'=>$this->destino($s,'unidades_medida',(int)$p['id_unidad_origen']),'codigo_barra'=>$p['codigo_barra'],'stock_minimo'=>$p['stock_minimo'],'es_insumo'=>(bool)$p['es_insumo'],'es_vendible'=>(bool)$p['es_vendible']]);
        } elseif ($a['tipo']==='SERVICIO') {
            if (!DB::table('Servicios')->where('id_articulo',$id)->exists()) DB::table('Servicios')->insert(['id_articulo'=>$id]);
        } else {
            $c=$this->validar($a['combo'],['inicio'=>'present|nullable|date_format:Y-m-d H:i:s','fin'=>'present|nullable|date_format:Y-m-d H:i:s']);
            abort_if($c['inicio'] && $c['fin'] && $c['fin'] <= $c['inicio'],422,'Fin debe ser posterior a inicio.');
            DB::table('Combos')->updateOrInsert(['id_articulo'=>$id],['id_sucursal'=>$s,'inicio'=>$c['inicio'],'fin'=>$c['fin']]);
        }
        return $id;
    }
    private function guardarPrecio(int $s,?int $id,array $d): int {
        $p=$this->validar($d,['id_articulo_origen'=>'required|integer|min:1|max:2147483647','tipo_cliente'=>'required|in:Minorista,Mayorista','cantidad'=>'required|numeric|min:0.000001|max:999999999999.999999|decimal:0,6','precio'=>'required|numeric|min:0|max:999999999999.99|decimal:0,2','vigente_desde'=>'required|date_format:Y-m-d H:i:s','vigente_hasta'=>'present|nullable|date_format:Y-m-d H:i:s|after:vigente_desde','activo'=>'required|boolean']);
        $art=$this->destino($s,'articulos',(int)$p['id_articulo_origen']);
        $tipo=DB::table('TiposCliente')->where('nombre',$p['tipo_cliente'])->value('id_tipo_cliente');
        abort_unless($tipo,409,'Tipo de cliente no disponible.');
        $row=['id_articulo'=>$art,'id_tipo_cliente'=>$tipo,'cantidad'=>$p['cantidad'],'precio'=>$p['precio'],'vigente_desde'=>$p['vigente_desde'],'vigente_hasta'=>$p['vigente_hasta'],'activo'=>(bool)$p['activo']];
        $dup=DB::table('Precios')->where('id_articulo',$art)->where('id_tipo_cliente',$tipo)->where('cantidad',$p['cantidad'])->where('vigente_desde',$p['vigente_desde']);
        if ($id !== null) $dup->where('id_precio','<>',$id);
        abort_if($dup->exists(),409,'Precio con la misma clave comercial ya existe.');
        if ($id===null) return (int)DB::table('Precios')->insertGetId($row,'id_precio');
        abort_unless(DB::table('Precios')->where('id_precio',$id)->where('id_articulo',$art)->exists(),409,'Precio ausente o articulo distinto.');
        DB::table('Precios')->where('id_precio',$id)->update($row); return $id;
    }
    private function guardarLista(int $s,int $o,?int $id,array $d,bool $insumos): int {
        $v=$this->validar($d,['items'=>'present|array|max:500','items.*.id_articulo_origen'=>'required|integer|min:1|max:2147483647|distinct','items.*.cantidad'=>'required|numeric|min:0.000001|max:999999999999.999999|decimal:0,6']);
        $padre=$this->destino($s,'articulos',$o);
        abort_unless($id===null || $id===$padre,409,'Mapeo incompatible.');
        $sub=$insumos?'Servicios':'Combos';
        abort_unless(DB::table($sub)->where('id_articulo',$padre)->exists(),409,'Subtipo padre incorrecto.');
        $rows=[]; $tabla=$insumos?'InsumosServicio':'DetallesCombo'; $fk=$insumos?'id_servicio':'id_combo';
        foreach ($v['items'] as $item) {
            $h=$this->destino($s,'articulos',(int)$item['id_articulo_origen']);
            abort_if($h===$padre,422,'No se admite autorreferencia.');
            if ($insumos) abort_unless(DB::table('Productos')->where('id_articulo',$h)->where('es_insumo',1)->exists(),422,'Insumo debe ser producto habilitado.');
            else abort_unless(DB::table('Articulos')->where('id_articulo',$h)->whereIn('tipo',['PRODUCTO','SERVICIO'])->exists(),422,'No se admiten combos anidados en esta beta.');
            $rows[]=[$fk=>$padre,($insumos?'id_producto':'id_articulo')=>$h,($insumos?'cantidad_base':'cantidad')=>$item['cantidad']];
        }
        DB::table($tabla)->where($fk,$padre)->delete();
        if ($rows) DB::table($tabla)->insert($rows);
        return $padre;
    }
}
