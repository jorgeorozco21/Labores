<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Permisos extends Model
{
    use hasFactory;

    protected $table = "permisos";

    protected $fillable = [
        "modulo",
        "permiso",
        "span",
        "url",
        "path",
        "orden"
    ];

    public function permisos(){
        return $this->hasMany(AccesoPermiso::class, "id_permiso");
    }
}
