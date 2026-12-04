<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UsuarioPermiso extends Pivot
{
    protected $table = 'UsuariosPermisos';
    public $timestamps = false;
    public $incrementing = false;
    // Clave compuesta: operar mediante relaciones pivot o Query Builder con ambas columnas.

    protected $fillable = [
        'id_usuario',
        'id_permiso',
        'permitido',
    ];

    protected $casts = [
        'permitido' => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function permiso()
    {
        return $this->belongsTo(Permiso::class, 'id_permiso', 'id_permiso');
    }
}
