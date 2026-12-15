<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialBajasEquiposComputo extends Model
{
    use HasFactory;

    protected $table = 'historial_bajas_equipos_computo';

    protected $fillable = [
        'id_computadora',
        'descripcion'
    ];

    public function computadora()
    {
        return $this->belongsTo(Computadora::class, 'id_computadora');
    }
}
