<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Institucion;

class Grupo extends Model
{
    use HasFactory;

    protected $table = "grupos";

    protected $fillable = [
        "nombre",
        "id_institucion"
    ];

    public function institucion(){
        return $this->belongsTo(Institucion::class, 'id_institucion');
    }

    public function grupoLaboratorio(){
        return $this->hasMany(GrupoLaboratorio::class, 'id_grupo');
    }

    public function jerarquia(){
        return $this->hasMany(Jerarquia::class, 'id_grupo');
    }

    public function grupoUsuario(){
        return $this->hasMany(GrupoUsuario::class, 'id_grupo');
    }

    public function grupoAccesos(){
        return $this->hasMany(GrupoAccesos::class, 'id_grupo');
    }

    public function accesosOperaciones(){
        return $this->hasMany(AccesoOperaciones::class, 'id_grupo_creador');
    }
}
