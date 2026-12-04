<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Precio extends Model
{
    protected $table = 'Precios';
    public $timestamps = false;
    protected $primaryKey = 'id_precio';

    protected $fillable = [
        'id_articulo',
        'id_tipo_cliente',
        'cantidad',
        'precio',
        'vigente_desde',
        'vigente_hasta',
        'activo',
    ];

    protected $casts = [
        'cantidad' => 'decimal:6',
        'precio' => 'decimal:2',
        'vigente_desde' => 'datetime',
        'vigente_hasta' => 'datetime',
        'activo' => 'boolean',
    ];

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }

    public function tipoCliente()
    {
        return $this->belongsTo(TipoCliente::class, 'id_tipo_cliente', 'id_tipo_cliente');
    }
}
