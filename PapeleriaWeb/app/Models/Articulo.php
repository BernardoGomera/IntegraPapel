<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Articulo extends Model
{
    protected $table = 'Articulos';
    public $timestamps = false;
    protected $primaryKey = 'id_articulo';

    protected $fillable = [
        'id_categoria',
        'codigo',
        'nombre',
        'descripcion',
        'tipo',
        'activo',
        'fecha_registro',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_registro' => 'datetime',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    public function producto()
    {
        return $this->hasOne(Producto::class, 'id_articulo', 'id_articulo');
    }

    public function servicio()
    {
        return $this->hasOne(Servicio::class, 'id_articulo', 'id_articulo');
    }

    public function combo()
    {
        return $this->hasOne(Combo::class, 'id_articulo', 'id_articulo');
    }

    public function precios()
    {
        return $this->hasMany(Precio::class, 'id_articulo', 'id_articulo');
    }

    public function detallesVenta()
    {
        return $this->hasMany(DetalleVenta::class, 'id_articulo', 'id_articulo');
    }

    public function detallesCombo()
    {
        return $this->hasMany(DetalleCombo::class, 'id_articulo', 'id_articulo');
    }

    public function sincronizaciones()
    {
        return $this->hasMany(Sincronizacion::class, 'id_articulo', 'id_articulo');
    }
}
