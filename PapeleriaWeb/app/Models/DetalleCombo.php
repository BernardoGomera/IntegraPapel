<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class DetalleCombo extends Pivot
{
    protected $table = 'DetallesCombo';
    public $timestamps = false;
    public $incrementing = false;
    // Clave compuesta: operar mediante relaciones pivot o Query Builder con ambas columnas.

    protected $fillable = [
        'id_combo',
        'id_articulo',
        'cantidad',
    ];

    protected $casts = [
        'cantidad' => 'decimal:6',
    ];

    public function combo()
    {
        return $this->belongsTo(Combo::class, 'id_combo', 'id_articulo');
    }

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }
}
