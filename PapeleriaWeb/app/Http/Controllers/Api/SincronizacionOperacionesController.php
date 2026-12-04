<?php
namespace App\Http\Controllers\Api;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

class SincronizacionOperacionesController
{
    public function clientes(Request $r) { return $this->recibir($r, 'clientes'); }
    public function proveedores(Request $r) { return $this->recibir($r, 'proveedores'); }
    public function compras(Request $r) { return $this->recibir($r, 'compras'); }
    public function ventas(Request $r) { return $this->recibir($r, 'ventas'); }
    public function pagos(Request $r) { return $this->recibir($r, 'pagos'); }
    public function movimientos(Request $r) { return $this->recibir($r, 'movimientos'); }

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
        return DB::transaction(function () use ($s,$o,$ver,$uuid,$d,$hash,$v,$entidad,$u) {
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
            abort_if(!$crear && !in_array($entidad,['clientes','proveedores'],true),409,'Los documentos y movimientos confirmados son inmutables en esta beta.');
            $actor = (int)$u->id_usuario;
            if (in_array($entidad,['compras','ventas','movimientos'],true) && array_key_exists('id_usuario_origen',$d)) {
                $a = $this->validar($d,['id_usuario_origen'=>self::ID]);
                $actor = $this->destino($s,'usuarios',(int)$a['id_usuario_origen']);
                abort_unless(DB::table('Usuarios')->where('id_usuario',$actor)->where('id_sucursal',$s)->exists(),409,'Usuario de otra sucursal o inexistente.');
            }
            $dest = match($entidad) {
                'clientes' => $this->guardarPersona($s,$id,$d,false),
                'proveedores' => $this->guardarPersona($s,$id,$d,true),
                'compras' => $this->guardarDocumento($s,$actor,$d,false),
                'ventas' => $this->guardarDocumento($s,$actor,$d,true),
                'pagos' => $this->guardarPago($s,$d),
                'movimientos' => $this->guardarMovimiento($s,$actor,$d),
            };
            abort_if($dest > 2147483647,409,'Identificador excede capacidad del mapeo actual.');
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
    private const ID = 'required|integer|min:1|max:2147483647';
    private const Q = 'required|numeric|min:0.000001|max:999999999999.999999|decimal:0,6';
    private const COST = 'required|numeric|min:0|max:999999999999.999999|decimal:0,6';
    private const MONEY = 'required|numeric|min:0|max:999999999999.99|decimal:0,2';
    private const DATE = 'required|date_format:Y-m-d H:i:s';
    private function tipoCliente(string $nombre): int {
        $id=DB::table('TiposCliente')->where('nombre',$nombre)->value('id_tipo_cliente');
        abort_unless($id,409,'Tipo de cliente inexistente.'); return (int)$id;
    }
    private function guardarPersona(int $s,?int $id,array $d,bool $proveedor): int {
        $rules=['nombre'=>'required|string|max:150','telefono'=>'present|nullable|string|max:25','correo'=>'present|nullable|email|max:254','activo'=>'required|boolean'];
        $rules += $proveedor ? ['identificacion_fiscal'=>'present|nullable|string|max:20','direccion'=>'present|nullable|string|max:250'] : ['tipo_cliente'=>'required|in:Minorista,Mayorista'];
        $a=$this->validar($d,$rules);
        if (!$proveedor) { $a['id_tipo_cliente']=$this->tipoCliente($a['tipo_cliente']); unset($a['tipo_cliente']); }
        $tabla=$proveedor?'Proveedores':'Clientes'; $pk=$proveedor?'id_proveedor':'id_cliente';
        if ($id===null) return (int)DB::table($tabla)->insertGetId($a,$pk);
        abort_unless(DB::table($tabla)->where($pk,$id)->exists(),409,'Registro mapeado ausente.');
        DB::table($tabla)->where($pk,$id)->update($a); return $id;
    }
    private function guardarDocumento(int $s,int $usuario,array $d,bool $venta): int {
        $rules=['fecha'=>self::DATE,'estado'=>'required|in:CONFIRMADA','total'=>self::MONEY,'detalles'=>'required|array|min:1|max:500','detalles.*.id_origen'=>self::ID.'|distinct','detalles.*.id_articulo_origen'=>self::ID,'detalles.*.cantidad'=>self::Q,'detalles.*.costo_unitario'=>self::COST];
        $rules += $venta ? ['id_cliente_origen'=>'present|nullable|integer|min:1|max:2147483647','numero_comprobante'=>'required|string|max:50','tipo_cliente'=>'required|in:Minorista,Mayorista','detalles.*.precio_aplicado'=>self::MONEY,'detalles.*.descuento'=>self::MONEY] : ['id_proveedor_origen'=>self::ID,'referencia'=>'present|nullable|string|max:80'];
        $a=$this->validar($d,$rules);
        $tabla=$venta?'Ventas':'Compras'; $pk=$venta?'id_venta':'id_compra'; $dt=$venta?'DetallesVenta':'DetallesCompra'; $dk=$venta?'id_detalle_venta':'id_detalle_compra'; $ent=$venta?'detalles_venta':'detalles_compra';
        $row=['id_sucursal'=>$s,'id_usuario'=>$usuario,'fecha'=>$a['fecha'],'estado'=>'CONFIRMADA','total'=>$a['total']];
        if ($venta) {
            $row += ['id_cliente'=>$a['id_cliente_origen']===null?null:$this->destino($s,'clientes',(int)$a['id_cliente_origen']),'numero_comprobante'=>$a['numero_comprobante'],'id_tipo_cliente'=>$this->tipoCliente($a['tipo_cliente'])];
            abort_if(DB::table('Ventas')->where('id_sucursal',$s)->where('numero_comprobante',$a['numero_comprobante'])->exists(),409,'Comprobante ocupado.');
        } else $row += ['id_proveedor'=>$this->destino($s,'proveedores',(int)$a['id_proveedor_origen']),'referencia'=>$a['referencia']];
        $id=(int)DB::table($tabla)->insertGetId($row,$pk);
        foreach ($a['detalles'] as $item) {
            $o=(int)$item['id_origen']; abort_if($this->mapeo($s,$ent,$o)->exists(),409,'Detalle ya mapeado.');
            $art=$this->destino($s,'articulos',(int)$item['id_articulo_origen']);
            abort_unless(DB::table($venta?'Articulos':'Productos')->where('id_articulo',$art)->exists(),409,'Articulo o producto ausente.');
            $precio=$venta?$item['precio_aplicado']:$item['costo_unitario']; $desc=$venta?$item['descuento']:0;
            $calc=DB::selectOne('SELECT ROUND(CAST(? AS DECIMAL(18,6))*CAST(? AS DECIMAL(18,6))-CAST(? AS DECIMAL(14,2)),2) AS subtotal',[$item['cantidad'],$precio,$desc])->subtotal;
            abort_if($calc<0 || $calc>999999999999.99,422,'Subtotal fuera de rango.');
            $dr=[$pk=>$id,($venta?'id_articulo':'id_producto')=>$art,'cantidad'=>$item['cantidad'],'costo_unitario'=>$item['costo_unitario'],'subtotal'=>$calc];
            if ($venta) $dr+=['precio_aplicado'=>$precio,'descuento'=>$desc];
            $did=(int)DB::table($dt)->insertGetId($dr,$dk); abort_if($did>2147483647,409,'Detalle fuera de rango de mapeo.');
            DB::table('MapeoSincronizacion')->insert(['id_sucursal'=>$s,'entidad'=>$ent,'id_origen'=>$o,'id_destino'=>$did,'version_origen'=>1]);
        }
        $ok=DB::table($dt)->where($pk,$id)->selectRaw('SUM(subtotal) = CAST(? AS DECIMAL(14,2)) AS coincide',[$a['total']])->first();
        abort_unless((int)$ok->coincide===1,422,'Total no coincide con los detalles.'); return $id;
    }
    private function guardarPago(int $s,array $d): int {
        $a=$this->validar($d,['id_venta_origen'=>self::ID,'metodo'=>'required|string|max:50','monto'=>self::MONEY,'referencia'=>'present|nullable|string|max:100','fecha'=>self::DATE]);
        abort_unless($a['monto']>0,422,'Monto debe ser positivo.');
        $id=$this->destino($s,'ventas',(int)$a['id_venta_origen']);
        $v=DB::table('Ventas')->where('id_venta',$id)->where('id_sucursal',$s)->where('estado','CONFIRMADA')->lockForUpdate()->first(); abort_unless($v,409,'Venta no disponible.');
        $met=DB::table('MetodosPago')->where('nombre',$a['metodo'])->value('id_metodo'); abort_unless($met,409,'Metodo de pago inexistente.');
        $ok=DB::table('PagosVenta')->where('id_venta',$id)->selectRaw('COALESCE(SUM(monto),0)+CAST(? AS DECIMAL(14,2)) <= CAST(? AS DECIMAL(14,2)) AS permitido',[$a['monto'],$v->total])->first();
        abort_unless((int)$ok->permitido===1,422,'Pagos superan el total de venta.');
        return (int)DB::table('PagosVenta')->insertGetId(['id_venta'=>$id,'id_metodo'=>$met,'monto'=>$a['monto'],'referencia'=>$a['referencia'],'fecha'=>$a['fecha']],'id_pago');
    }
    private function guardarMovimiento(int $s,int $usuario,array $d): int {
        $a=$this->validar($d,['id_producto_origen'=>self::ID,'tipo_movimiento'=>'required|string|max:80','cantidad_base'=>self::Q,'costo_unitario'=>self::COST,'id_detalle_compra_origen'=>'present|nullable|integer|min:1|max:2147483647','id_detalle_venta_origen'=>'present|nullable|integer|min:1|max:2147483647','motivo'=>'present|nullable|string|max:250','fecha'=>self::DATE]);
        $prod=$this->destino($s,'articulos',(int)$a['id_producto_origen']); abort_unless(DB::table('Productos')->where('id_articulo',$prod)->exists(),409,'Producto inexistente.');
        $t=DB::table('TiposMovimiento')->where('nombre',$a['tipo_movimiento'])->first(); abort_unless($t && in_array($t->direccion,['ENTRADA','SALIDA'],true),422,'Tipo de movimiento invalido.');
        $c=$a['id_detalle_compra_origen']; $v=$a['id_detalle_venta_origen']; abort_if($c!==null && $v!==null,422,'Solo una referencia por movimiento.');
        $c=$c===null?null:$this->destino($s,'detalles_compra',(int)$c); $v=$v===null?null:$this->destino($s,'detalles_venta',(int)$v);
        if ($t->nombre==='Compra') abort_unless($c!==null,422,'Compra requiere detalle.');
        if (in_array($t->nombre,['Venta directa','Venta de combo','Consumo de servicio'],true)) abort_unless($v!==null,422,'Venta o consumo requiere detalle.');
        if ($c!==null) {
            $det=DB::table('DetallesCompra as d')->join('Compras as c','c.id_compra','=','d.id_compra')->where('d.id_detalle_compra',$c)->where('c.id_sucursal',$s)->where('c.estado','CONFIRMADA')->select('d.*')->first();
            abort_unless($det && (int)$det->id_producto===$prod,409,'Detalle de compra incompatible.');
        }
        if ($v!==null) {
            $det=DB::table('DetallesVenta as d')->join('Ventas as v','v.id_venta','=','d.id_venta')->where('d.id_detalle_venta',$v)->where('v.id_sucursal',$s)->where('v.estado','CONFIRMADA')->select('d.*')->first(); abort_unless($det,409,'Detalle de venta incompatible.');
            if ($t->nombre==='Venta directa') abort_unless((int)$det->id_articulo===$prod,409,'Producto distinto del vendido.');
        }
        return (int)DB::table('Movimientos')->insertGetId(['id_producto'=>$prod,'id_sucursal'=>$s,'id_usuario'=>$usuario,'id_tipo_movimiento'=>$t->id_tipo_movimiento,'cantidad_base'=>$a['cantidad_base'],'costo_unitario'=>$a['costo_unitario'],'id_detalle_compra'=>$c,'id_detalle_venta'=>$v,'motivo'=>$a['motivo'],'fecha'=>$a['fecha']],'id_movimiento');
    }
}
