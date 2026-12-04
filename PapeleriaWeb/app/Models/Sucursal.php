<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sucursal extends Model
{
    protected $table = 'Sucursales';
    public $timestamps = false;
    protected $primaryKey = 'id_sucursal';

    protected $fillable = [
        'id_papeleria',
        'nombre',
        'direccion',
        'telefono',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function papeleria()
    {
        return $this->belongsTo(Papeleria::class, 'id_papeleria', 'id_papeleria');
    }

    public function usuarios()
    {
        return $this->hasMany(Usuario::class, 'id_sucursal', 'id_sucursal');
    }

    public function combos()
    {
        return $this->hasMany(Combo::class, 'id_sucursal', 'id_sucursal');
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'id_sucursal', 'id_sucursal');
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class, 'id_sucursal', 'id_sucursal');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_sucursal', 'id_sucursal');
    }

    public function sincronizaciones()
    {
        return $this->hasMany(Sincronizacion::class, 'id_sucursal', 'id_sucursal');
    }
}
