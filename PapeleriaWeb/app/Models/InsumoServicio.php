<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class InsumoServicio extends Pivot
{
    protected $table = 'InsumosServicio';
    public $timestamps = false;
    public $incrementing = false;
    // Clave compuesta: operar mediante relaciones pivot o Query Builder con ambas columnas.

    protected $fillable = [
        'id_servicio',
        'id_producto',
        'cantidad_base',
    ];

    protected $casts = [
        'cantidad_base' => 'decimal:6',
    ];

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'id_servicio', 'id_articulo');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_articulo');
    }
}
