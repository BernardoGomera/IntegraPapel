<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleVenta extends Model
{
    protected $table = 'DetallesVenta';
    public $timestamps = false;
    protected $primaryKey = 'id_detalle_venta';

    protected $fillable = [
        'id_venta',
        'id_articulo',
        'cantidad',
        'precio_aplicado',
        'costo_unitario',
        'descuento',
        'subtotal',
    ];

    protected $casts = [
        'cantidad' => 'decimal:6',
        'precio_aplicado' => 'decimal:2',
        'costo_unitario' => 'decimal:6',
        'descuento' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function venta()
    {
        return $this->belongsTo(Venta::class, 'id_venta', 'id_venta');
    }

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_detalle_venta', 'id_detalle_venta');
    }
}
