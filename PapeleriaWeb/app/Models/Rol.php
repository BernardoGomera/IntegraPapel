<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    protected $table = 'Roles';
    public $timestamps = false;
    protected $primaryKey = 'id_rol';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function rolesPermisos()
    {
        return $this->hasMany(RolPermiso::class, 'id_rol', 'id_rol');
    }

    public function usuarios()
    {
        return $this->hasMany(Usuario::class, 'id_rol', 'id_rol');
    }

    public function permisos()
    {
        return $this->belongsToMany(Permiso::class, 'RolesPermisos', 'id_rol', 'id_permiso')->using(RolPermiso::class);
    }
}
