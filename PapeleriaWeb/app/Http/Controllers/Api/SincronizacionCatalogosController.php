<?php

namespace App\Http\Controllers\Api;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

class SincronizacionCatalogosController
{
    public function __invoke(Request $request)
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof Usuario && $usuario->activo
            && $usuario->currentAccessToken() instanceof PersonalAccessToken
            && $usuario->tokenCan('sincronizar'), 403);

        $v = $request->validate([
            'id_operacion' => 'required|uuid',
            'entidad' => 'required|in:categorias,unidades_medida',
            'operacion' => 'required|in:CREAR,ACTUALIZAR',
            'id_origen' => 'required|integer|min:1|max:2147483647',
            'version_origen' => 'required|integer|min:1|max:2147483647',
            'datos' => 'required|array',
        ]);
        $categoria = $v['entidad'] === 'categorias';
        $tabla = $categoria ? 'Categorias' : 'UnidadesMedida';
        $pk = $categoria ? 'id_categoria' : 'id_unidad';
        $reglas = $categoria
            ? ['nombre'=>'required|string|max:100','descripcion'=>'present|nullable|string|max:250','activo'=>'required|boolean']
            : ['nombre'=>'required|string|max:50','abreviatura'=>'required|string|max:15'];
        $d = Validator::make($v['datos'], $reglas)->validate();
        $datos = $categoria
            ? ['nombre'=>$d['nombre'], 'descripcion'=>$d['descripcion'], 'activo'=>(bool)$d['activo']]
            : ['nombre'=>$d['nombre'], 'abreviatura'=>$d['abreviatura']];
        $uuid = strtolower($v['id_operacion']);
        $origen = (int)$v['id_origen'];
        $version = (int)$v['version_origen'];
        $sucursal = (int)$usuario->id_sucursal;
        $hash = hash('sha256', json_encode([$sucursal,$v['entidad'],$v['operacion'],$origen,$version,$datos], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return DB::transaction(function () use ($v,$tabla,$pk,$datos,$uuid,$origen,$version,$sucursal,$hash) {
            // Una sola fuente de escritura por sucursal; serializa sus recepciones.
            $s = DB::table('Sucursales')->where('id_sucursal',$sucursal)->lockForUpdate()->first();
            abort_unless($s && $s->activo && DB::table('Papelerias')->where('id_papeleria',$s->id_papeleria)->where('activo',1)->exists(), 403);
            $map = DB::table('MapeoSincronizacion')->where('id_sucursal',$sucursal)
                ->where('entidad',$v['entidad'])->where('id_origen',$origen);
            $m = (clone $map)->first();
            $r = DB::table('RecepcionesSincronizacion')->where('id_operacion',$uuid)->first();
            if ($r) {
                abort_unless((int)$r->id_sucursal === $sucursal && hash_equals($r->hash_contenido,$hash) && $m, 409, 'Identificador de operacion reutilizado o mapeo ausente.');
                return response()->json(['estado'=>'duplicado','id_operacion'=>$uuid,'id_destino'=>(int)$m->id_destino,'version_origen'=>$version]);
            }
            if ($v['operacion'] === 'CREAR') {
                abort_if($m,409,'El registro de origen ya existe; use ACTUALIZAR.');
                $destino = DB::table($tabla)->insertGetId($datos,$pk);
                DB::table('MapeoSincronizacion')->insert(['id_sucursal'=>$sucursal,'entidad'=>$v['entidad'],'id_origen'=>$origen,'id_destino'=>$destino,'version_origen'=>$version]);
            } else {
                abort_unless($m && $version > (int)$m->version_origen,409,'Registro sin mapeo o version no superior.');
                $destino = (int)$m->id_destino;
                abort_unless(DB::table($tabla)->where($pk,$destino)->exists(),409,'Registro destino ausente.');
                DB::table($tabla)->where($pk,$destino)->update($datos);
                $map->update(['version_origen'=>$version]);
            }
            DB::table('RecepcionesSincronizacion')->insert(['id_operacion'=>$uuid,'id_sucursal'=>$sucursal,'entidad'=>$v['entidad'],'version_origen'=>$version,'hash_contenido'=>$hash]);
            return response()->json(['estado'=>'recibido','id_operacion'=>$uuid,'id_destino'=>(int)$destino,'version_origen'=>$version],201);
        }, 3);
    }
}
