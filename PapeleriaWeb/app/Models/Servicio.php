<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    protected $table = 'Servicios';
    public $timestamps = false;
    protected $primaryKey = 'id_articulo';
    public $incrementing = false;

    protected $fillable = [
        'id_articulo',
    ];

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }

    public function insumosServicio()
    {
        return $this->hasMany(InsumoServicio::class, 'id_servicio', 'id_articulo');
    }

    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'InsumosServicio', 'id_servicio', 'id_producto')->using(InsumoServicio::class)->withPivot('cantidad_base');
    }
}
