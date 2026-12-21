<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GestionSolicitudesPrestamosPendientes extends Component
{
    // Globales
    public $laboratorios;
    public $filtro = 'Sin Filtro';
    public $buscador = '';
    public $infoUsuario = [];
    public $esComputo = false;
    public $laboratoriosPermitidos;

    // Modal Materiales
    public $mostrarModalMateriales = false;
    public ?int $solicitudModalId = null;
    public array $materialesModal = [];

    public function mount()
    {
        $this->infoUsuario = [
            'id' => session('id_usuario'),
            'nombre' => session('nombre'),
            'email' => session('email'),
        ];

        $this->laboratoriosPermitidos = 
            DB::table('grupo_laboratorios as gl')
            ->where('gl.id_grupo','=',session('id_grupo'))
            ->pluck('gl.id_laboratorio')
            ->toArray()
        ;

        $this->laboratorios = 
            DB::table('laboratorios as l')
            ->select(
                'l.id',
                'l.nombre'
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->whereIn('l.tipo', ['prestamos', 'mixto'])
            ->get()
        ;
    }

    public function render()
    {
        $solicitudes = 
            DB::table('solicitudes as s')
            ->join('laboratorios as l', function($join) {
                $join->on(
                    DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"), 
                    '=', 
                    'l.id'
                );
            })
            ->select(
                's.id',
                's.created_at as fecha',
                's.info_usuario',
                's.info_material'
            )
            ->where('l.id_institucion', '=', session('id_institucion'))
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('auditoria as a')
                    ->whereColumn('a.id_solicitud', 's.id');
            })
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->whereRaw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER) = ?", [(int) $this->filtro]))
            ->when($this->buscador !== '', fn ($query) => $query->where(function ($q){
                    $q->whereRaw("CAST(s.id AS TEXT) ILIKE ?", '%'.$this->buscador.'%')
                        ->orWhereRaw("s.info_usuario->>'nombre' ILIKE ?", '%'.$this->buscador.'%');
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->orderByDesc('s.created_at')
            ->get();

        return view('livewire.gestion-solicitudes-prestamos-pendientes', [
            'solicitudes' => $solicitudes
        ]);
    }

    public function abrirModalMateriales($solicitudId)
    {
        $solicitud = 
            DB::table('solicitudes')
            ->select(
                'id', 
                'info_material'
            )
            ->where('id','=',$solicitudId)
            ->first()
        ;

        if (!$solicitud){
            return;
        }

        $raw = $solicitud->info_material;
        $this->materialesModal = is_string($raw) ? (json_decode($raw, true) ?? []) : (array) ($raw ?? []);
        $this->solicitudModalId = $solicitud->id;
        $this->mostrarModalMateriales = true;
    }

    public function cerrarModalMateriales()
    {
        $this->mostrarModalMateriales = false;
        $this->solicitudModalId = null;
        $this->materialesModal = [];
    }

    public function aprobarSolicitud($solicitudId)
    {
        DB::transaction(function () use ($solicitudId){
            $existe = DB::table('solicitudes')->where('id','=',$solicitudId)->lockForUpdate()->exists();

            if (!$existe){
                return;
            }

            DB::table('auditoria')->insert([
                'id_solicitud' => $solicitudId,
                'estado' => 'aceptada',
                'info_usuario' => json_encode($this->infoUsuario),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        session()->flash('success', "Solicitud #{$solicitudId} aprobada.");
    }

    public function rechazarSolicitud(int $solicitudId, string|int $idLaboratorio, string|int $idUsuario)
    {
        DB::transaction(function () use ($solicitudId, $idLaboratorio, $idUsuario){
            $solicitud = DB::table('solicitudes')->where('id','=',$solicitudId)->lockForUpdate()->first();

            if (!$solicitud){
                return;
            }

            $materiales = is_string($solicitud->info_material) ? (json_decode($solicitud->info_material, true) ?? []) : (array) ($solicitud->info_material ?? []);

            foreach ($materiales as $m){
                if (isset($m['id'], $m['cantidad'])){
                    DB::table('inventarios')->where('id','=',$m['id'])->where('id_laboratorio','=',$idLaboratorio)->increment('cantidad_disponible', (int)$m['cantidad']);
                }
            }

            DB::table('solicitudes_eliminadas')->insert([
                'id_solicitud' => $solicitudId,
                'id_laboratorio' => $idLaboratorio,
                'id_usuario' => $idUsuario,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::table('solicitudes')->where('id','=',$solicitudId)->delete();
        });

        session()->flash('success', "Solicitud #{$solicitudId} rechazada.");
    }
}
