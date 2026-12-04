<?php
namespace App\Http\Controllers\Api;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class SincronizacionSeguridadController {
    public function roles(Request $r) { return $this->recibir($r,'roles'); }
    public function usuarios(Request $r) { return $this->recibir($r,'usuarios'); }
    private function ordenar(array $a): array { if (!array_is_list($a)) ksort($a); foreach ($a as &$v) if (is_array($v)) $v=$this->ordenar($v); return $a; }
    private function mapa($s,$e,$o) { return DB::table('MapeoSincronizacion')->where('id_sucursal',$s)->where('entidad',$e)->where('id_origen',$o); }
    private function permiso($codigo) {
        $id=DB::table('Permisos')->where('codigo',$codigo)->value('id_permiso');
        abort_unless($id,422,'Codigo de permiso no provisionado en web.'); return (int)$id;
    }
    private function recibir(Request $r,string $e) {
        $u=$r->user();
        abort_unless($u instanceof Usuario && $u->activo && $u->currentAccessToken() instanceof PersonalAccessToken && $u->tokenCan('sincronizar-seguridad'),403);
        abort_unless(DB::table('Roles')->where('id_rol',$u->id_rol)->where('nombre','Propietario')->exists(),403);
        $v=$r->validate(['id_operacion'=>'required|uuid','operacion'=>'required|in:CREAR,ACTUALIZAR','id_origen'=>'required|integer|min:1|max:2147483647','version_origen'=>'required|integer|min:1|max:2147483647','datos'=>'required|array']);
        $s=(int)$u->id_sucursal; $o=(int)$v['id_origen']; $ver=(int)$v['version_origen']; $uuid=strtolower($v['id_operacion']); $d=$v['datos'];
        $hash=hash('sha256',json_encode([$s,$e,$v['operacion'],$o,$ver,$this->ordenar($d)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        return DB::transaction(function() use($s,$o,$ver,$uuid,$d,$hash,$v,$e,$u) {
            $suc=DB::table('Sucursales')->where('id_sucursal',$s)->lockForUpdate()->first();
            abort_unless($suc && $suc->activo && DB::table('Papelerias')->where('id_papeleria',$suc->id_papeleria)->where('activo',1)->exists(),403);
            $q=$this->mapa($s,$e,$o); $m=(clone $q)->first();
            $rec=DB::table('RecepcionesSincronizacion')->where('id_operacion',$uuid)->first();
            if($rec) { abort_unless((int)$rec->id_sucursal===$s && hash_equals($rec->hash_contenido,$hash) && $m,409,'UUID reutilizado.'); return response()->json(['estado'=>'duplicado','id_operacion'=>$uuid,'id_destino'=>(int)$m->id_destino,'version_origen'=>$ver]); }
            $crear=$v['operacion']==='CREAR'; abort_unless($crear ? !$m : ($m && $ver>(int)$m->version_origen),409,'Operacion incompatible o version antigua.');
            $id=$m?(int)$m->id_destino:null;
            if($e==='roles') {
                $a=Validator::make($d,['nombre'=>'required|string|max:50','descripcion'=>'present|nullable|string|max:250','permisos'=>'present|array|max:100','permisos.*'=>'required|string|max:80|distinct'])->validate();
                abort_if(in_array(mb_strtolower(trim($a['nombre'])),['propietario','encargado','empleado'],true),422,'Nombre reservado para roles base.');
                $per=[]; foreach($a['permisos'] as $p) $per[]=$this->permiso($p);
                $row=['nombre'=>$a['nombre'],'descripcion'=>$a['descripcion']];
                if($crear) $id=(int)DB::table('Roles')->insertGetId($row,'id_rol');
                else { abort_unless(DB::table('Roles')->where('id_rol',$id)->exists(),409); DB::table('Roles')->where('id_rol',$id)->update($row); }
                DB::table('RolesPermisos')->where('id_rol',$id)->delete(); foreach($per as $p) DB::table('RolesPermisos')->insert(['id_rol'=>$id,'id_permiso'=>$p]);
            } else {
                $a=Validator::make($d,['nombre'=>'required|string|max:150','usuario'=>'required|string|max:80','id_rol_origen'=>'required|integer|min:1|max:2147483647','activo'=>'required|boolean','permisos'=>'present|array|max:100','permisos.*.codigo'=>'required|string|max:80|distinct','permisos.*.permitido'=>'required|boolean'])->validate();
                abort_if(array_key_exists('contrasena_hash',$d)||array_key_exists('contrasena',$d),422,'No enviar credenciales.');
                $rol=$this->mapa($s,'roles',(int)$a['id_rol_origen'])->value('id_destino'); abort_unless($rol && DB::table('Roles')->where('id_rol',$rol)->exists(),409,'Rol no sincronizado.');
                $per=[]; foreach($a['permisos'] as $p) $per[]=['id_permiso'=>$this->permiso($p['codigo']),'permitido'=>$p['permitido']];
                $qUser=DB::table('Usuarios')->where('usuario',$a['usuario']); if(!$crear) $qUser->where('id_usuario','<>',$id); abort_if($qUser->exists(),409,'Nombre de usuario ocupado.');
                $row=['nombre'=>$a['nombre'],'usuario'=>$a['usuario'],'id_rol'=>$rol,'activo'=>$a['activo']];
                if($crear) $id=(int)DB::table('Usuarios')->insertGetId($row+['id_sucursal'=>$s,'contrasena_hash'=>Hash::make(Str::random(64))],'id_usuario');
                else { abort_if($id===(int)$u->id_usuario,403); abort_unless(DB::table('Usuarios')->where('id_usuario',$id)->where('id_sucursal',$s)->exists(),409); DB::table('Usuarios')->where('id_usuario',$id)->where('id_sucursal',$s)->update($row); }
                DB::table('UsuariosPermisos')->where('id_usuario',$id)->delete(); foreach($per as $p) DB::table('UsuariosPermisos')->insert($p+['id_usuario'=>$id]);
                if(!$a['activo']) DB::table('personal_access_tokens')->where('tokenable_type',(new Usuario)->getMorphClass())->where('tokenable_id',$id)->delete();
            }
            if($crear) DB::table('MapeoSincronizacion')->insert(['id_sucursal'=>$s,'entidad'=>$e,'id_origen'=>$o,'id_destino'=>$id,'version_origen'=>$ver]); else $q->update(['version_origen'=>$ver]);
            DB::table('RecepcionesSincronizacion')->insert(['id_operacion'=>$uuid,'id_sucursal'=>$s,'entidad'=>$e,'version_origen'=>$ver,'hash_contenido'=>$hash]);
            return response()->json(['estado'=>'recibido','id_operacion'=>$uuid,'id_destino'=>$id,'version_origen'=>$ver],$crear?201:200);
        },3);
    }
}
