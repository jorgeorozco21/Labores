<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jerarquia extends Model
{
    use HasFactory;

    protected $table = 'jerarquia';

    protected $fillable = [
        'id_grupo',
        'id_jerarquia_padre'
    ];

    public function grupo()
    {
        return $this->belongsTo(Grupo::class, 'id_grupo');
    }

    public function jerarquiaPadre()
    {
        return $this->belongsTo(Jerarquia::class, 'id_jerrarquia_padre');
    }
}
