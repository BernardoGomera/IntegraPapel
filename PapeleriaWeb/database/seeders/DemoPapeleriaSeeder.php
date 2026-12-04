<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoPapeleriaSeeder extends Seeder
{
    public function run(): void
    {
        if (strtolower(DB::connection()->getDatabaseName()) !== 'papeleriaweb' || !app()->environment('local')) {
            throw new \RuntimeException('Solo se permite en PapeleriaWeb con APP_ENV=local.');
        }
        DB::transaction(function () {
            if (DB::table('Papelerias')->where('nombre', 'Papelería Horizonte DEMO')->exists() || DB::table('Articulos')->where('codigo', 'like', 'DEMO-%')->exists()) {
                throw new \RuntimeException('Los datos DEMO ya existen o hay códigos reservados. No se insertó nada.');
            }
            $id = fn ($t, $d) => DB::table($t)->insertGetId($d);
            $add = fn ($t, $d) => DB::table($t)->insert($d);
            $ref = function ($t, $key, $name) {
                $value = DB::table($t)->where('nombre', $name)->value($key);
                if ($value === null) throw new \RuntimeException("Falta el catálogo inicial: $t / $name");
                return $value;
            };
            $minor = $ref('TiposCliente','id_tipo_cliente','Minorista');
            $mayor = $ref('TiposCliente','id_tipo_cliente','Mayorista');
            $roles = [];
            foreach (['Propietario','Encargado','Empleado'] as $r) $roles[] = $ref('Roles','id_rol',$r);
            $metodos = [];
            foreach (['Efectivo','Tarjeta','Transferencia'] as $m) $metodos[] = $ref('MetodosPago','id_metodo',$m);
            $movCompra = $ref('TiposMovimiento','id_tipo_movimiento','Compra');
            $movVenta = $ref('TiposMovimiento','id_tipo_movimiento','Venta directa');
            $movCombo = $ref('TiposMovimiento','id_tipo_movimiento','Venta de combo');
            $movServicio = $ref('TiposMovimiento','id_tipo_movimiento','Consumo de servicio');
            $p = $id('Papelerias',['nombre'=>'Papelería Horizonte DEMO','telefono'=>null,'correo'=>'horizonte@example.test']);
            $s = $id('Sucursales',['id_papeleria'=>$p,'nombre'=>'Sucursal principal DEMO','direccion'=>'Santo Domingo, República Dominicana']);
            $users = [];
            $password = Hash::make('DemoLocal!2026');
            foreach (['Administrador','Encargada','Cajera 1','Cajero 2','Auxiliar 1','Auxiliar 2'] as $i=>$nombre) {
                $users[] = $id('Usuarios',['id_sucursal'=>$s,'id_rol'=>$roles[min($i,2)],'nombre'=>$nombre.' DEMO','usuario'=>$i===0?'demo.admin':'demo.usuario'.($i+1),'contrasena_hash'=>$password]);
            }
            foreach (['dashboard','articulos','inventario','ventas','compras','rentabilidad','usuarios','sincronizacion'] as $j=>$mod) {
                $pid = DB::table('Permisos')->where('codigo','ver.'.$mod)->value('id_permiso');
                if (!$pid) $pid=$id('Permisos',['codigo'=>'ver.'.$mod,'descripcion'=>'Consultar '.$mod]);
                foreach ($roles as $k=>$rid) if ($k===0 || ($k===1 && $mod!=='usuarios') || ($k===2 && in_array($mod,['articulos','inventario','ventas']))) DB::table('RolesPermisos')->insertOrIgnore(['id_rol'=>$rid,'id_permiso'=>$pid]);
            }
            DB::table('UsuariosPermisos')->insertOrIgnore(['id_usuario'=>$users[2],'id_permiso'=>DB::table('Permisos')->where('codigo','ver.ventas')->value('id_permiso'),'permitido'=>true]);
            $cats=[];
            foreach (['Escolar','Oficina','Papel','Arte','Escritura','Tecnología','Organización','Manualidades','Impresión','Paquetes'] as $n) $cats[]=$id('Categorias',['nombre'=>$n.' DEMO','descripcion'=>'Categoría de demostración']);
            $unit=$id('UnidadesMedida',['nombre'=>'Unidad DEMO','abreviatura'=>'ud']);
            $providers=[]; foreach (['Distribuidora Escolar','Papel del Caribe','Suministros Oficina','Arte y Color','Tecnología Urbana','Materiales del Este','Comercial Horizonte','Empaques Central'] as $n) $providers[]=$id('Proveedores',['nombre'=>$n.' DEMO']);
            $clients=[]; for($i=0;$i<30;$i++) $clients[]=$id('Clientes',['nombre'=>'Cliente DEMO '.($i+1),'id_tipo_cliente'=>$i%5===0?$mayor:$minor]);
            $products=[
                ['Cuaderno rayado 100 hojas',85],['Cuaderno cuadriculado',90],['Mochila escolar',650],['Cartuchera',160],['Regla 30 cm',35],
                ['Grapadora pequeña',180],['Grapas caja',55],['Perforadora',220],['Tijera oficina',100],['Cinta adhesiva',45],
                ['Hoja bond carta',2],['Cartulina blanca',25],['Papel fotográfico carta',15],['Papel adhesivo carta',12],['Sobre manila',10],
                ['Acuarelas 12 colores',180],['Pincel fino',45],['Marcadores 12 colores',220],['Crayones 12 colores',95],['Block de dibujo',140],
                ['Lápiz HB',15],['Bolígrafo azul',20],['Bolígrafo negro',20],['Borrador blanco',15],['Sacapuntas',25],
                ['Memoria USB 32 GB',450],['Cable USB C',250],['Mouse USB',350],['Audífonos básicos',400],['Adaptador USB',200],
                ['Carpeta de anillas',180],['Folder carta',15],['Separadores',90],['Archivador',280],['Portadocumentos',125],
                ['Pegamento en barra',55],['Silicona líquida',95],['Foamy carta',35],['Papel crepé',30],['Cinta decorativa',40],
                ['Hoja bond oficio',3],['Hoja satinada carta',5],['Cartulina hilo',45],['Papel de colores',5],['Sobre blanco',8],
                ['Corrector líquido',55],['Resaltador amarillo',40],['Marcador permanente',65],['Notas adhesivas',75],['Clip caja',45]
            ];
            $items=[]; $prod=[]; $base=now()->startOfDay()->subDays(60);
            $article=function($code,$name,$type,$cat,$price,$cost) use($id,$add,$minor,$mayor,$base,&$items){
                $a=$id('Articulos',['id_categoria'=>$cat,'codigo'=>$code,'nombre'=>$name,'descripcion'=>'Artículo de demostración','tipo'=>$type,'fecha_registro'=>$base->toDateTimeString()]);
                foreach ([$minor=>$price,$mayor=>round($price*0.9,2)] as $t=>$pr) $add('Precios',['id_articulo'=>$a,'id_tipo_cliente'=>$t,'cantidad'=>1,'precio'=>$pr,'vigente_desde'=>$base->toDateTimeString()]);
                $items[$a]=['price'=>$price,'cost'=>$cost,'type'=>$type,'parts'=>[]]; return $a;
            };
            foreach ($products as $i=>[$n,$price]) {
                $cost=round($price*0.62,2); $a=$article(sprintf('DEMO-P%03d',$i+1),$n,'PRODUCTO',$cats[min(8,intdiv($i,5))],$price,$cost);
                $add('Productos',['id_articulo'=>$a,'id_unidad_base'=>$unit,'stock_minimo'=>15,'es_insumo'=>in_array($i,[10,11,12,13,40,41,42,43]),'es_vendible'=>true]); $prod[]=$a;
            }
            $services=[['Fotocopia blanco y negro',5,10],['Impresión a color carta',20,10],['Impresión blanco y negro carta',10,10],['Impresión fotográfica carta',75,12],['Impresión adhesiva',50,13],['Impresión en cartulina',60,11],['Impresión oficio',15,40],['Impresión satinada',35,41],['Impresión cartulina hilo',100,42],['Impresión papel de colores',20,43],['Copia oficio',8,40],['Impresión de tarea',12,10],['Impresión de documento',10,10],['Impresión de invitación',55,11],['Impresión de etiqueta',45,13]];
            foreach ($services as $i=>[$n,$price,$pi]) { $part=$prod[$pi]; $a=$article(sprintf('DEMO-S%03d',$i+1),$n,'SERVICIO',$cats[8],$price,$items[$part]['cost']); $add('Servicios',['id_articulo'=>$a]); $add('InsumosServicio',['id_servicio'=>$a,'id_producto'=>$part,'cantidad_base'=>1]); $items[$a]['parts']=[$part=>1]; }
            $combos=[['Kit escolar básico',[0,20,23,24]],['Kit escritura',[20,21,22,23]],['Kit arte',[15,16,17]],['Kit oficina',[5,6,9]],['Kit manualidades',[35,36,37,38]]];
            foreach ($combos as $i=>[$n,$indices]) { $parts=[];$price=0;$cost=0;foreach($indices as $pi){$part=$prod[$pi];$parts[$part]=1;$price+=$items[$part]['price'];$cost+=$items[$part]['cost'];} $a=$article(sprintf('DEMO-C%03d',$i+1),$n,'COMBO',$cats[9],round($price*.95,2),$cost);$add('Combos',['id_articulo'=>$a,'id_sucursal'=>$s]);foreach($parts as $part=>$qty)$add('DetallesCombo',['id_combo'=>$a,'id_articulo'=>$part,'cantidad'=>$qty]);$items[$a]['parts']=$parts; }
            // Compras anteriores a todas las ventas; cada producto recibe al menos 100 unidades.
            for($i=0;$i<60;$i++) {
                $a=$prod[$i%50];$qty=100;$cost=$items[$a]['cost'];$total=round($qty*$cost,2);$date=$base->copy()->addDays(intdiv($i,3))->toDateTimeString();
                $buy=$id('Compras',['id_proveedor'=>$providers[$i%8],'id_sucursal'=>$s,'id_usuario'=>$users[1],'fecha'=>$date,'referencia'=>sprintf('DEMO-COMP-%03d',$i+1),'total'=>$total,'estado'=>'CONFIRMADA']);
                $detail=$id('DetallesCompra',['id_compra'=>$buy,'id_producto'=>$a,'cantidad'=>$qty,'costo_unitario'=>$cost,'subtotal'=>$total]);
                $add('Movimientos',['id_producto'=>$a,'id_sucursal'=>$s,'id_usuario'=>$users[1],'id_tipo_movimiento'=>$movCompra,'cantidad_base'=>$qty,'costo_unitario'=>$cost,'id_detalle_compra'=>$detail,'fecha'=>$date]);
            }
            $keys=array_keys($items);
            for($i=0;$i<300;$i++) {
                $a=$keys[$i%70];$item=$items[$a];$qty=1+$i%3;$customerIndex=$i%30;$type=$customerIndex%5===0?$mayor:$minor;$price=$type===$mayor?round($item['price']*.9,2):$item['price'];$total=round($qty*$price,2);$date=$base->copy()->addDays(20+intdiv($i,8))->addHours(9+$i%8)->toDateTimeString();$u=$users[2+$i%4];
                $v=$id('Ventas',['id_sucursal'=>$s,'id_usuario'=>$u,'id_cliente'=>$clients[$customerIndex],'fecha'=>$date,'numero_comprobante'=>sprintf('DEMO-V-%04d',$i+1),'total'=>$total,'id_tipo_cliente'=>$type,'estado'=>'CONFIRMADA']);
                $d=$id('DetallesVenta',['id_venta'=>$v,'id_articulo'=>$a,'cantidad'=>$qty,'precio_aplicado'=>$price,'costo_unitario'=>$item['cost'],'subtotal'=>$total]);
                $add('PagosVenta',['id_venta'=>$v,'id_metodo'=>$metodos[$i%3],'monto'=>$total,'fecha'=>$date]);
                $parts=$item['type']==='PRODUCTO'?[$a=>1]:$item['parts'];$mt=match($item['type']){'PRODUCTO'=>$movVenta,'SERVICIO'=>$movServicio,'COMBO'=>$movCombo};
                foreach($parts as $part=>$q)$add('Movimientos',['id_producto'=>$part,'id_sucursal'=>$s,'id_usuario'=>$u,'id_tipo_movimiento'=>$mt,'cantidad_base'=>$qty*$q,'costo_unitario'=>$items[$part]['cost'],'id_detalle_venta'=>$d,'fecha'=>$date]);
            }
            foreach(array_slice($keys,0,12) as $i=>$a) $add('Sincronizaciones',['id_sucursal'=>$s,'id_articulo'=>$a,'operacion'=>'PUBLICAR','version_origen'=>1,'estado'=>$i<9?'ENVIADO':($i<11?'PENDIENTE':'ERROR'),'intentos'=>$i<9?1:($i<11?0:2),'fecha_envio'=>$i<9?now():null,'ultimo_error'=>$i===11?'Simulación de conexión interrumpida':null]);
            $this->command?->info('Datos DEMO insertados: 70 artículos, 60 compras, 300 ventas, 6 usuarios.');
        });
    }
}
