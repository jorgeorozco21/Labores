<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BajasEquiposComputo extends Model
{
    use HasFactory;

    protected $table = 'bajas_equipos_computo';

    protected $fillable = [
        'id_reporte',
        'descripcion'
    ];

    public function reporte()
    {
        return $this->belongsTo(SolicitudComputo::class, 'id_reporte');
    }
}
