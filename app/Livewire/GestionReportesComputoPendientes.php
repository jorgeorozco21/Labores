<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GestionReportesComputoPendientes extends Component
{
    // Globales
    public $laboratorios;
    public $filtro = 'Sin Filtro';
    public $filtroTipo = 'Sin Filtro';
    public $buscador = '';
    public $esComputo = true;
    public $laboratoriosPermitidos;

    // Modal descripcion
    public $mostrarModalDescripcion = false;
    public ?int $solicitudDescripcionId = null;
    public $descripcionModal = '';

    // Modal reportes anteriores
    public $mostrarModalReportesAnteriores = false;
    public ?int $solicitudReportesId = null;
    public $reportesAnteriores = [];

    public function mount()
    {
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
            ->whereIn('l.tipo',['computo','mixto'])
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->get()
        ;
    }

    public function render()
    {
        $reportes = 
            DB::table('solicitudes_computo as s')
            ->join('computadoras as c','c.id','=','s.id_computadora')
            ->join('laboratorios as l','l.id','=','c.id_laboratorio')
            ->select(
                's.id',
                's.id_computadora',
                's.tipo',
                'c.numero_computadora',
                'l.nombre',
                's.descripcion',
                's.created_at as fecha'
            )
            ->where('c.estado','=','activo')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('auditoria_computo as a')
                    ->whereColumn('a.id_solicitud', 's.id');
            })
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->where('c.id_laboratorio','=',(int)$this->filtro))
            ->when($this->filtroTipo !== 'Sin Filtro' && $this->filtroTipo !== '',fn ($query) => $query->where('s.tipo','=',$this->filtroTipo))
            ->when($this->buscador != '',fn ($query) => $query->where(function ($q){
                    $q->whereRaw('CAST(s.id AS TEXT) ILIKE ?', ['%'.$this->buscador.'%'])
                        ->orWhereRaw('CAST(c.numero_computadora AS TEXT) ILIKE ?', ['%'.$this->buscador.'%']);
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->orderByDesc('s.created_at')
            ->get();
        ;

        return view('livewire.gestion-reportes-computo-pendientes', [
            'reportes' => $reportes
        ]);
    }

    public function abrirModalDescripcion(int $solicitudId)
    {
        $reporte = 
            DB::table('solicitudes_computo')
            ->select(
                'id', 
                'descripcion'
            )
            ->where('id','=',$solicitudId)
            ->first()
        ;

        $this->solicitudDescripcionId = $reporte->id;
        $this->descripcionModal = (string)$reporte->descripcion;
        $this->mostrarModalDescripcion = true;
    }

    public function cerrarModalDescripcion()
    {
        $this->mostrarModalDescripcion = false;
        $this->solicitudDescripcionId = null;
        $this->descripcionModal = '';
    }

    public function abrirModalReportesAnteriores(int $computadoraId, int $solicitudId)
    {
        $this->solicitudReportesId = $solicitudId;

        $this->reportesAnteriores = 
            DB::table('solicitudes_computo as s')
            ->leftJoin('auditoria_computo as a', function ($join) {
                $join->on('s.id','=','a.id_solicitud')
                    ->whereRaw('a.id = (SELECT MAX(id) FROM auditoria_computo WHERE id_solicitud = s.id)');
            })
            ->select(
                's.id',
                's.tipo',
                's.descripcion',
                's.created_at as fecha',
                'a.estado'
            )
            ->where('s.id_computadora','=',$computadoraId)
            ->where('s.id','<',$solicitudId)
            ->where(function ($q){
                $q->whereNull('a.estado')->orWhere('a.estado','!=','completado');
            })
            ->orderByDesc('s.created_at')
            ->get()
        ;

        $this->mostrarModalReportesAnteriores = true;
    }

    public function cerrarModalReportesAnteriores()
    {
        $this->mostrarModalReportesAnteriores = false;
        $this->solicitudReportesId = null;
        $this->reportesAnteriores = [];
    }

    public function aprobarReporteComputo(int $solicitudId)
    {
        DB::transaction(function () use ($solicitudId){
            DB::table('auditoria_computo')->insert([
                'id_solicitud' => $solicitudId,
                'estado' => 'aceptada',
                'info_usuario' => json_encode([
                    'id' => session('id_usuario'),
                    'nombre' => session('nombre'),
                    'email' => session('email'),
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        session()->flash('success', "Solicitud #{$solicitudId} aprobada.");
    }

    public function rechazarReporteComputo(int $solicitudId): void
    {
        DB::transaction(function () use ($solicitudId) {
            DB::table('solicitudes_computo')->where('id', '=', $solicitudId)->delete();
        });

        session()->flash('success', "Solicitud #{$solicitudId} rechazada.");
    }
}
