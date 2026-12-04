<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoCliente extends Model
{
    protected $table = 'TiposCliente';
    public $timestamps = false;
    protected $primaryKey = 'id_tipo_cliente';

    protected $fillable = [
        'nombre',
    ];

    public function precios()
    {
        return $this->hasMany(Precio::class, 'id_tipo_cliente', 'id_tipo_cliente');
    }

    public function clientes()
    {
        return $this->hasMany(Cliente::class, 'id_tipo_cliente', 'id_tipo_cliente');
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class, 'id_tipo_cliente', 'id_tipo_cliente');
    }
}
