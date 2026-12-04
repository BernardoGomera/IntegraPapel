<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permiso extends Model
{
    protected $table = 'Permisos';
    public $timestamps = false;
    protected $primaryKey = 'id_permiso';

    protected $fillable = [
        'codigo',
        'descripcion',
    ];

    public function rolesPermisos()
    {
        return $this->hasMany(RolPermiso::class, 'id_permiso', 'id_permiso');
    }

    public function usuariosPermisos()
    {
        return $this->hasMany(UsuarioPermiso::class, 'id_permiso', 'id_permiso');
    }

    public function roles()
    {
        return $this->belongsToMany(Rol::class, 'RolesPermisos', 'id_permiso', 'id_rol')->using(RolPermiso::class);
    }

    public function usuarios()
    {
        return $this->belongsToMany(Usuario::class, 'UsuariosPermisos', 'id_permiso', 'id_usuario')->using(UsuarioPermiso::class)->withPivot('permitido');
    }
}
