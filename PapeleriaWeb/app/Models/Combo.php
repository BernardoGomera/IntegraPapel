<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Combo extends Model
{
    protected $table = 'Combos';
    public $timestamps = false;
    protected $primaryKey = 'id_articulo';
    public $incrementing = false;

    protected $fillable = [
        'id_articulo',
        'id_sucursal',
        'inicio',
        'fin',
    ];

    protected $casts = [
        'inicio' => 'datetime',
        'fin' => 'datetime',
    ];

    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'id_articulo', 'id_articulo');
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function detallesCombo()
    {
        return $this->hasMany(DetalleCombo::class, 'id_combo', 'id_articulo');
    }

    public function articulos()
    {
        return $this->belongsToMany(Articulo::class, 'DetallesCombo', 'id_combo', 'id_articulo')->using(DetalleCombo::class)->withPivot('cantidad');
    }
}
