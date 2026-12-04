<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model
{
    protected $table = 'MetodosPago';
    public $timestamps = false;
    protected $primaryKey = 'id_metodo';

    protected $fillable = [
        'nombre',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function pagosVenta()
    {
        return $this->hasMany(PagoVenta::class, 'id_metodo', 'id_metodo');
    }
}
