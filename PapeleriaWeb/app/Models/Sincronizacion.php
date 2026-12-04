<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sincronizacion extends Model
{
    protected $table = 'Sincronizaciones';
    public $timestamps = false;
    protected $primaryKey = 'id_sincronizacion';

    protected $fillable = [
        'id_sucursal',
        'operacion',
        'version_origen',
        'estado',
        'intentos',
        'fecha_creacion',
        'fecha_envio',
        'ultimo_error',
        'id_articulo',
    ];

    protected $casts = [
        'fecha_creacion' => 'datetime',
        'fecha_envio' => 'datetime',
    ];

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }
}
