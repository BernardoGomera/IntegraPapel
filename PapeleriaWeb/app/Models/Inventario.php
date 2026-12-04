<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Vista SQL: exclusivamente para consultas.
class Inventario extends Model
{
    protected $table = 'vw_Inventario';
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = null;
    protected $guarded = ['*'];
    protected $casts = [
        'existencia' => 'decimal:6',
        'valor_inventario' => 'decimal:6',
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
