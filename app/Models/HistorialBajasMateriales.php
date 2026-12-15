<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialBajasMateriales extends Model
{
    use HasFactory;

    protected $table = 'historial_bajas_materiales';

    protected $fillable = [
        "id_inventario",
        "descripcion",
        "cantidad"
    ];

    public function inventario()
    {
        return $this->belongsTo(Inventario::class, 'id_inventario');
    }
}
