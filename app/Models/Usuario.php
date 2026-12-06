<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Institucion;

class Usuario extends Model
{
    use HasFactory;

    protected $table = "usuarios";

    protected $fillable = [
        "nombre_usuario",
        "email",
        "contrasena",
        "nombre",
        "id_institucion"
    ];

    public function institucion(){
        return $this->belongsTo(Institucion::class, 'iD_institucion');
    }

    public function solicitudEliminada(){
        return $this->hasMany(SolicitudEliminada::class, "id_usuario");
    }

    public function grupoUsuario(){
        return $this->hasMany(GrupoUsuario::class, "id_usuario");
    }
}
