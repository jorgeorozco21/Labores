<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class EstadosSolicitudesPrestamos extends Component
{
    // Globales
    public string|int $idLaboratorio;
    public $laboratorio;
    public $esVistaMateriales = false;
    public $carritoAbierto = false;
    public bool $puedeCancelar = false;

    // Solicitud 
    public ?int $solicitudSeleccionadaId = null;
    public ?string $estadoSolicitudSeleccionada = null;
    public $tipoSolicitudSeleccionada = '';
    public array $materialesSeleccionados = [];

    public function mount(string|int $id)
    {
        $this->idLaboratorio = $id;
        $this->esVistaMateriales = request()->routeIs('materiales');

        $this->laboratorio =
            DB::table('laboratorios as l')
            ->select(
                'l.id',
                'l.nombre',
                'l.tipo',
                'l.slug'
            )
            ->where('l.id','=',$id)
            ->first()
        ;
    }

    public function render()
    {
        if ($this->solicitudSeleccionadaId && $this->tipoSolicitudSeleccionada === 'activa'){
            $actual = DB::table('solicitudes as s')
                ->leftJoin('auditoria as a', function ($join){
                    $join->on('s.id', '=', 'a.id_solicitud')
                        ->whereRaw('a.id = (SELECT MAX(id) FROM auditoria WHERE id_solicitud = s.id)');
                })
                ->select('s.id', 's.info_material', 'a.estado')
                ->where('s.id', '=', $this->solicitudSeleccionadaId)
                ->first();

            if ($actual){
                $this->estadoSolicitudSeleccionada = $actual->estado;
                $raw = $actual->info_material;
                $this->materialesSeleccionados = is_string($raw) ? (json_decode($raw, true) ?? []) : (array) ($raw ?? []);
            }else{
                $this->cerrarPanelSolicitud();
            }
        }

        $solicitudes_eliminadas = 
            DB::table('solicitudes_eliminadas as s')
            ->select(
                's.id',
                's.id_solicitud',
                's.created_at as fecha'
            )
            ->where('s.id_usuario','=',session('id_usuario'))
            ->where('s.id_laboratorio','=',$this->idLaboratorio)
            ->get()
        ;
    
        $solicitudes = 
            DB::table('solicitudes as s')
            ->leftJoin('auditoria as a', function($join) {
                $join->on('s.id', '=', 'a.id_solicitud')
                    ->whereRaw('a.id = (SELECT MAX(id) FROM auditoria WHERE id_solicitud = s.id)');
            })
            ->select(
                's.id',
                's.created_at as fecha',
                'a.estado'
            )
            ->where(function($query) {
                $query->where('a.estado', '!=', 'recibido')
                    ->orWhereNull('a.estado');  
            })
            ->where('s.info_usuario->idLaboratorio','=',$this->idLaboratorio)
            ->where('s.info_usuario->id','=',session('id_usuario'))
            ->get()
        ;

        return view('livewire.estados-solicitudes-prestamos', [
            'solicitudes_eliminadas' => $solicitudes_eliminadas,
            'solicitudes' => $solicitudes
        ]);
    }

    public function puedeCancelarSolicitud()
    {
        if ($this->tipoSolicitudSeleccionada !== 'activa' || !$this->solicitudSeleccionadaId){
            return false;
        }

        return is_null($this->estadoSolicitudSeleccionada) || $this->estadoSolicitudSeleccionada === '' || $this->estadoSolicitudSeleccionada === 'null';
    }

    public function seleccionarSolicitud(int $id, ?string $estado = null)
    {
        $this->solicitudSeleccionadaId = $id;
        $this->estadoSolicitudSeleccionada = $estado;
        $this->carritoAbierto = true;
        $this->puedeCancelar = is_null($estado) || $estado === '' || $estado === 'null';

        $solicitud = 
            DB::table('solicitudes')
            ->select(
                'info_material'
            )
            ->where('id','=',$id)
            ->first()
        ;

        $raw = $solicitud?->info_material ?? [];
        $this->materialesSeleccionados = is_string($raw) ? (json_decode($raw, true) ?? []) : (array) $raw;
    }

    public function cargarmaterialesSeleccionados()
    {
        if (!$this->solicitudSeleccionadaId){
            $this->materialesSeleccionados = [];
            return;
        }

        if ($this->tipoSolicitudSeleccionada === 'activa'){
            $solicitud = 
                DB::table('solicitudes')
                ->select(
                    'info_material'
                )
                ->where('id','=',$this->solicitudSeleccionadaId)
                ->first()
            ;

            if (!$solicitud){
                $this->cerrarPanelSolicitud();
                return;
            }

            $raw = $solicitud->info_material;
            $this->materialesSeleccionados = is_string($raw) ? (json_decode($raw, true) ?? []) : (array) ($raw ?? []);
        }else{
            $eliminada =
                DB::table('solicitudes_eliminadas')
                ->where('id','=',$this->solicitudSeleccionadaId)
                ->first()
            ;

            if (!$eliminada){
                $this->cerrarPanelSolicitud();
                return;
            }

            $raw = $eliminada->info_material ?? [];
            $this->materialesSeleccionados = is_string($raw) ? (json_decode($raw, true) ?? []) : (array) ($raw ?? []);
        }
    }

    public function cerrarPanelSolicitud()
    {
        $this->carritoAbierto = false;
        $this->solicitudSeleccionadaId = null;
        $this->estadoSolicitudSeleccionada = null;
        $this->tipoSolicitudSeleccionada = '';
        $this->materialesSeleccionados = [];
    }

    public function cancelarSolicitud(): void
    {
        if (!$this->puedeCancelar || !$this->solicitudSeleccionadaId){
            return;
        }

        $id = $this->solicitudSeleccionadaId;

        DB::transaction(function () use ($id){
            $solicitud = DB::table('solicitudes')->where('id', '=', $id)->lockForUpdate()->first();

            if (!$solicitud){
                return;
            }

            $materiales = is_string($solicitud->info_material) ? (json_decode($solicitud->info_material, true) ?? []) : (array) ($solicitud->info_material ?? []);

            foreach ($materiales as $m){
                if (isset($m['id'], $m['cantidad'])){
                    DB::table('inventarios')->where('id','=',$m['id'])->where('id_laboratorio','=',$this->idLaboratorio)->increment('cantidad_disponible', (int) $m['cantidad']);
                }
            }

            DB::table('auditoria')->where('id_solicitud','=',$id)->delete();
            DB::table('solicitudes')->where('id','=',$id)->delete();
        });

        $this->materialesSeleccionados = [];
        $this->solicitudSeleccionadaId = null;
        $this->estadoSolicitudSeleccionada = null;
        $this->puedeCancelar = false;
        $this->carritoAbierto = false;

        session()->flash('success', 'Solicitud cancelada.');
    }

    public function eliminarSolicitudEliminada(int $id)
    {
        DB::table('solicitudes_eliminadas')->where('id','=',$id)->where('id_usuario', '=', session('id_usuario'))->delete();

        if ($this->solicitudSeleccionadaId === $id && $this->tipoSolicitudSeleccionada === 'eliminada'){
            $this->cerrarPanelSolicitud();
        }
    }
}
