<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReporteMaterial extends Model
{

    use HasFactory;

    protected $table = "reportes_materiales";

    protected $fillable = [
        "id_inventario",
        'info_usuario',
        "cantidad",
        "descripcion",
        "id_institucion"
    ];

    protected $casts = [
        "info_usuario" => "array"
    ];

    public function baja()
    {
        return $this->belongsTo(BajasMateriales::class, 'id_reporte');
    }

    public function inventario()
    {
        return $this->belongTo(Inventario::class, 'id_inventario');
    }

    public function institucion()
    {
        return $this->belongsTo(Institucion::class, 'id_institucion');
    }
}
