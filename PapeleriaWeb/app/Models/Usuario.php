<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

use Laravel\Sanctum\HasApiTokens;


class Usuario extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'Usuarios';
    public $timestamps = false;
    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'id_sucursal',
        'id_rol',
        'nombre',
        'usuario',
        'contrasena_hash',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    protected $hidden = ['contrasena_hash'];

    public function getAuthPasswordName()
    {
        return 'contrasena_hash';
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function usuariosPermisos()
    {
        return $this->hasMany(UsuarioPermiso::class, 'id_usuario', 'id_usuario');
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'id_usuario', 'id_usuario');
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class, 'id_usuario', 'id_usuario');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_usuario', 'id_usuario');
    }

    public function permisos()
    {
        return $this->belongsToMany(Permiso::class, 'UsuariosPermisos', 'id_usuario', 'id_permiso')->using(UsuarioPermiso::class)->withPivot('permitido');
    }
}
