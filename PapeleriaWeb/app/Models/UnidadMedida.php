<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnidadMedida extends Model
{
    protected $table = 'UnidadesMedida';
    public $timestamps = false;
    protected $primaryKey = 'id_unidad';

    protected $fillable = [
        'nombre',
        'abreviatura',
    ];

    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_unidad_base', 'id_unidad');
    }
}
