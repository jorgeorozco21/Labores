<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AccesoOperaciones extends Model
{
    use hasFactory;

    protected $table = "accesos_operaciones";

    protected $fillable =  [ 
        "nombre",
        "descripcion",
        "id_institucion"
    ];

    public function institucion(){
        return $this->belongsTo(Institucion::class, "id_institucion");
    }

    public function grupoAccesos(){
        return $this->hasMany(GrupoAccesos::class, "id_acceso");
    }

    public function accesosPermiso(){
        return $this->hasMany(AccesoPermiso::class, "id_acceso");
    }
}
