<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class HistorialUsuarios extends Component
{
    // Globales
    public $limiteBloqueo;
    public $laboratorios;
    public $filtro = 'Sin Filtro';
    public $buscador = '';
    public $esComputo = false;
    public $laboratoriosPermitidos;

    // Modal materiales
    public $mostrarModalMateriales = false;
    public ?int $idSolicitudMateriales = null;
    public $materialesModal = [];

    public function mount()
    {
        $configuracion = 
            DB::table('configuracion_avanzada as ca')
            ->select(
                'ca.limite_bloqueo'
            )
            ->where('ca.id_institucion','=',session('id_institucion'))
            ->first()
        ;

        $this->limiteBloqueo = $configuracion->limite_bloqueo;

        $this->laboratoriosPermitidos = 
            DB::table('grupo_laboratorios as gl')
            ->where('gl.id_grupo','=',session('id_grupo'))
            ->pluck('gl.id_laboratorio')
            ->toArray()
        ;

        $query =
            DB::table("laboratorios as l")
            ->select(
                "l.id",
                "l.nombre"
            )
            ->whereIn("l.tipo", ["prestamos", "mixto"])
            ->where("l.id_institucion","=",session("id_institucion"))
        ;

        if (session('admin') != true){
            $query->whereIn("l.id", $this->laboratoriosPermitidos);
        }

        $this->laboratorios = $query->orderBy("l.nombre","ASC")->orderBy("l.created_at","DESC")->get();
    }

    public function render()
    {
        $query = 
            DB::table('historial_usuarios as ha')
            ->join('laboratorios as l', function($join) {
                $join->on(
                    DB::raw("CAST(ha.info_usuario->>'idLaboratorio' AS INTEGER)"), 
                    '=', 
                    'l.id'
                );
            })
            ->select(
                'ha.id',
                'ha.info_usuario',
                'ha.descripcion',
                'ha.created_at',
                DB::raw("(
                    SELECT COUNT(*) 
                    FROM historial_usuarios ha_sub 
                    WHERE CAST(ha_sub.info_usuario->>'id' AS INTEGER) = CAST(ha.info_usuario->>'id' AS INTEGER)
                    AND ha_sub.estado = 'pendiente'
                    AND NOT EXISTS (
                        SELECT 1 
                        FROM historial_usuarios ha_sub_dup 
                        WHERE ha_sub_dup.id_solicitud = ha_sub.id_solicitud 
                        AND ha_sub_dup.id != ha_sub.id
                    )
                ) as total_usuario_pendientes")
            )
            ->where('ha.estado','=','pendiente')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereNotExists(function ($query) {
                $query->from('historial_usuarios as ha_dup')
                    ->whereColumn('ha_dup.id_solicitud','ha.id_solicitud')
                    ->where('ha_dup.id','!=',DB::raw('ha.id'));
            })
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '',function ($q){
                    $q->where(DB::raw("ha.info_usuario->>'idLaboratorio'"),'=', (string)$this->filtro);
                }
            )
            ->when($this->buscador !== '',function ($q){
                $q->where(DB::raw("CAST(ha.id AS TEXT)"),'ilike', '%'.$this->buscador.'%')
                    ->orWhere(DB::raw("ha.info_usuario->>'nombre'"),'ilike', '%'.$this->buscador.'%');
            })
        ;

        if (session('admin') != true){
            $query->whereIn('l.id',$this->laboratoriosPermitidos);
        }

        $historiales = $query->orderByDesc('ha.created_at')->get();

        return view('livewire.historial-usuarios', [
            'historiales' => $historiales
        ]);
    }

    public function abrirModalMateriales(int $historialId)
    {
        $registro = 
            DB::table('historial_usuarios')
            ->select('id','info_material')
            ->where('id','=',$historialId)
            ->first()
        ;

        $decodificado = is_string($registro->info_material) ? json_decode($registro->info_material, true) : (array)$registro->info_material;

        $this->idSolicitudMateriales = (int)$registro->id;
        $this->materialesModal = is_array($decodificado) ? $decodificado : [];
        $this->mostrarModalMateriales = true;
    }

    public function cerrarModalMateriales()
    {
        $this->mostrarModalMateriales = false;
        $this->idSolicitudMateriales = null;
        $this->materialesModal = [];
    }

    public function marcarRecibido(int $historialId)
    {
        $actualizado = false;

        DB::transaction(function () use ($historialId, &$actualizado){
            $historial = DB::table('historial_usuarios')
                ->where('id','=',$historialId)
                ->lockForUpdate()
                ->first();

            DB::table('historial_usuarios')->insert([
                'id_solicitud' => $historial->id_solicitud,
                'info_usuario' => $historial->info_usuario,
                'info_auditoria' => json_encode([
                    'id' => session('id_usuario'),
                    'nombre' => session('nombre'),
                    'email' => session('email'),
                ]),
                'info_material' => $historial->info_material,
                'estado' => 'recibido',
                'descripcion' => $historial->descripcion,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $actualizado = true;
        });

        if (!$actualizado) {
            session()->flash('error', 'No se pudo actualizar el historial.');
            return;
        }

        session()->flash('success', 'Historial actualizado correctamente.');
    }
}
