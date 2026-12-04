<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'Productos';
    public $timestamps = false;
    protected $primaryKey = 'id_articulo';
    public $incrementing = false;

    protected $fillable = [
        'id_articulo',
        'id_unidad_base',
        'codigo_barra',
        'stock_minimo',
        'es_insumo',
        'es_vendible',
    ];

    protected $casts = [
        'stock_minimo' => 'decimal:6',
        'es_insumo' => 'boolean',
        'es_vendible' => 'boolean',
    ];

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }

    public function unidadBase()
    {
        return $this->belongsTo(UnidadMedida::class, 'id_unidad_base', 'id_unidad');
    }

    public function detallesCompra()
    {
        return $this->hasMany(DetalleCompra::class, 'id_producto', 'id_articulo');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_producto', 'id_articulo');
    }

    public function insumosServicio()
    {
        return $this->hasMany(InsumoServicio::class, 'id_producto', 'id_articulo');
    }
}
