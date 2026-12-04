<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class RolPermiso extends Pivot
{
    protected $table = 'RolesPermisos';
    public $timestamps = false;
    public $incrementing = false;
    // Clave compuesta: operar mediante relaciones pivot o Query Builder con ambas columnas.

    protected $fillable = [
        'id_rol',
        'id_permiso',
    ];

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function permiso()
    {
        return $this->belongsTo(Permiso::class, 'id_permiso', 'id_permiso');
    }
}
