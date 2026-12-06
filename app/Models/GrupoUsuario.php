<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GrupoUsuario extends Model
{
    use hasFactory;

    protected $table = "grupo_usuarios";

    protected $fillable = [
        "id_grupo",
        "id_usuario"
    ];

    public function grupo(){
        return $this->belongsTo(Grupo::class, "id_grupo");
    }

    public function usuario(){
        return $this->belongsTo(Usuario::class, "id_usuario");
    }
}
