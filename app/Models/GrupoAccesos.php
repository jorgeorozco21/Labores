<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GrupoAccesos extends Model
{
    use hasFactory;

    protected $table = 'grupo_accesos';

    protected $fillable = [ 
        "id_grupo",
        "id_acceso"
    ];

    public function grupo(){
        return $this->belongsTo(Grupo::class, "id_grupo");
    }

    public function acceso(){
        return $this->belongsTo(AccesoOperaciones::class, "id_acceso");
    }
}
