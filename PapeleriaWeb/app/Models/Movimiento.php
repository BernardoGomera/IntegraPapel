<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    protected $table = 'Movimientos';
    public $timestamps = false;
    protected $primaryKey = 'id_movimiento';

    protected $fillable = [
        'id_producto',
        'id_sucursal',
        'id_usuario',
        'id_tipo_movimiento',
        'cantidad_base',
        'costo_unitario',
        'id_detalle_compra',
        'id_detalle_venta',
        'motivo',
        'fecha',
    ];

    protected $casts = [
        'cantidad_base' => 'decimal:6',
        'costo_unitario' => 'decimal:6',
        'fecha' => 'datetime',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_articulo');
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function tipoMovimiento()
    {
        return $this->belongsTo(TipoMovimiento::class, 'id_tipo_movimiento', 'id_tipo_movimiento');
    }

    public function detalleCompra()
    {
        return $this->belongsTo(DetalleCompra::class, 'id_detalle_compra', 'id_detalle_compra');
    }

    public function detalleVenta()
    {
        return $this->belongsTo(DetalleVenta::class, 'id_detalle_venta', 'id_detalle_venta');
    }
}
