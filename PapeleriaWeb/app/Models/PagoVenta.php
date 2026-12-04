<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PagoVenta extends Model
{
    protected $table = 'PagosVenta';
    public $timestamps = false;
    protected $primaryKey = 'id_pago';

    protected $fillable = [
        'id_venta',
        'id_metodo',
        'monto',
        'referencia',
        'fecha',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha' => 'datetime',
    ];

    public function venta()
    {
        return $this->belongsTo(Venta::class, 'id_venta', 'id_venta');
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class, 'id_metodo', 'id_metodo');
    }
}
