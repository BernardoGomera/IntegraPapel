<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Vista SQL: exclusivamente para consultas.
class RentabilidadVenta extends Model
{
    protected $table = 'vw_RentabilidadVentas';
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'id_venta';
    protected $guarded = ['*'];
    protected $casts = [
        'fecha' => 'datetime',
        'ingresos' => 'decimal:2',
        'costo' => 'decimal:6',
        'ganancia_bruta' => 'decimal:6',
    ];

    public function save(array $options = [])
    {
        throw new \LogicException('Vista de solo lectura');
    }

    public function delete()
    {
        throw new \LogicException('Vista de solo lectura');
    }
}
