<?php
namespace App\Http\Controllers\Publico;
use App\Http\Controllers\Controller;
use App\Models\Articulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PapeliaController extends Controller {
 private function base() {
  return Articulo::query()->where('activo',true)->whereHas('categoria',fn($q)=>$q->where('activo',true))->where(function($q){$q->where(fn($x)=>$x->where('tipo','PRODUCTO')->whereHas('producto',fn($p)=>$p->where('es_vendible',true)))->orWhere(fn($x)=>$x->where('tipo','SERVICIO')->whereHas('servicio'))->orWhere(fn($x)=>$x->where('tipo','COMBO')->whereHas('combo',fn($c)=>$c->where(fn($d)=>$d->whereNull('inicio')->orWhere('inicio','<=',now()))->where(fn($d)=>$d->whereNull('fin')->orWhere('fin','>',now()))));})->with(['categoria','precios'=>fn($q)=>$q->where('activo',true)->where('vigente_desde','<=',now())->where(fn($p)=>$p->whereNull('vigente_hasta')->orWhere('vigente_hasta','>',now()))->whereHas('tipoCliente',fn($t)=>$t->where('nombre','Minorista'))->orderBy('cantidad')->orderByDesc('vigente_desde')]);
 }
 public function inicio(){return view('papelia.listado',['modo'=>'inicio','titulo'=>'Todo para estudiar, trabajar y crear','articulos'=>$this->base()->orderBy('id_articulo')->limit(8)->get()]);}
 public function listado(Request $r,string $tipo){$tipos=['productos'=>'PRODUCTO','servicios'=>'SERVICIO','promociones'=>'COMBO'];abort_unless(isset($tipos[$tipo]),404);$f=$r->validate(['buscar'=>'nullable|string|max:100','categoria'=>'nullable|integer|min:1']);$q=$this->base()->where('tipo',$tipos[$tipo]);if(!empty($f['buscar']))$q->where(fn($x)=>$x->where('nombre','like','%'.$f['buscar'].'%')->orWhere('codigo','like','%'.$f['buscar'].'%'));if(!empty($f['categoria']))$q->where('id_categoria',$f['categoria']);return view('papelia.listado',['modo'=>$tipo,'titulo'=>ucfirst($tipo),'articulos'=>$q->orderBy('nombre')->paginate(12)->withQueryString(),'categorias'=>DB::table('Categorias')->where('activo',true)->orderBy('nombre')->get()]);}
 public function detalle(int $id){$a=$this->base()->findOrFail($id);$partes=$a->tipo==='COMBO'?DB::table('DetallesCombo as d')->join('Articulos as a','a.id_articulo','=','d.id_articulo')->where('d.id_combo',$id)->where('a.activo',true)->select('a.nombre','d.cantidad')->get():collect();return view('papelia.detalle',compact('a','partes'));}
 public function contacto(){return view('papelia.contacto',['sucursales'=>DB::table('Sucursales as s')->join('Papelerias as p','p.id_papeleria','=','s.id_papeleria')->where('s.activo',true)->where('p.activo',true)->select('s.nombre','s.direccion','s.telefono','p.telefono as telefono_papeleria','p.correo','p.nombre as papeleria')->get()]);}
}
