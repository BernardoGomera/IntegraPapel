<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoMovimiento extends Model
{
    protected $table = 'TiposMovimiento';
    public $timestamps = false;
    protected $primaryKey = 'id_tipo_movimiento';

    protected $fillable = [
        'nombre',
        'direccion',
    ];

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'id_tipo_movimiento', 'id_tipo_movimiento');
    }
}
