<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AccesoPermiso extends Model
{
    use hasFactory;

    protected $table = "accesos_permisos";

    protected $fillable = [
        "id_permiso",
        "id_acceso"
    ];

    public function permisos(){
        return $this->belongsTo(Permisos::class, "id_permiso");
    }

    public function accesos(){
        return $this->belongsTo(AccesoOperaciones::class, "id_acceso");
    }
}
