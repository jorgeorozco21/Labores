<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BajasMateriales extends Model
{
    use HasFactory;

    protected $table = 'bajas_materiales';

    protected $fillable = [
        'id_reporte',
        'descripcion',
        'cantidad'
    ];

    public function reporte()
    {
        return $this->belongsTo(ReporteMaterial::class, 'id_reporte');
    }
}
