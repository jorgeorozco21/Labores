<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Institucion;
use App\Models\Inventario;
use Illuminate\Support\Str;

class Laboratorio extends Model
{
    use HasFactory;

    protected $table = "laboratorios";

    protected $fillable = [
        "nombre",
        "tipo",
        "cantidad_computadoras",
        "id_institucion",
        "slug"
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::creating(function (Laboratorio $laboratorio){
            if (blank($laboratorio->slug)){
                $base = Str::slug($laboratorio->nombre);
                $laboratorio->slug = "{$base}-" . Str::lower(Str::random(5));
            }
        });
    }

    public function institucion(){
        return $this->belongsTo(Institucion::class, "id_institucion");
    }

    public function inventarios(){
        return $this->belongsTo(Inventario::class, "id_laboratorio");
    }

    public function solicitudEliminada(){
        return $this->hasMany(SolicitudEliminada::class, "id_laboratorio");
    }

    public function computadora(){
        return $this->hasMany(Computadora::class, 'id_laboratorio');
    }

    public function grupoLaboratorio(){
        return $this->hasMany(GrupoLaboratorio::class, 'id_laboratorio');
    }

    public function plantillaComputo(){
        return $this->hasMany(PlantillaComputo::class, 'id_laboratorio');
    }
}
