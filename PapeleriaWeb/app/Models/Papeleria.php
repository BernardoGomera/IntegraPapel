<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Papeleria extends Model
{
    protected $table = 'Papelerias';
    public $timestamps = false;
    protected $primaryKey = 'id_papeleria';

    protected $fillable = [
        'nombre',
        'telefono',
        'correo',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function sucursales()
    {
        return $this->hasMany(Sucursal::class, 'id_papeleria', 'id_papeleria');
    }
}
