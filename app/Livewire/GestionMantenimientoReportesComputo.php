<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GestionMantenimientoReportesComputo extends Component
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

    // Modal baja
    public $mostrarModalBaja = false;
    public ?int $reporteBajaId = null;
    public $motivoBaja = '';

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
                's.created_at as fecha',
                DB::raw('(SELECT estado FROM auditoria_computo 
                    WHERE id_solicitud = s.id 
                    ORDER BY id DESC LIMIT 1) as estado')
            )
            ->where('c.estado','=','activo')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereRaw('(SELECT estado FROM auditoria_computo 
                    WHERE id_solicitud = s.id 
                    ORDER BY id DESC LIMIT 1) NOT IN (?, ?, ?)', ['reparado', 'completado', 'solicitar baja'])
            ->whereExists(function ($query) {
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
            ->get()
        ;

        return view('livewire.gestion-mantenimiento-reportes-computo', [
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

    public function actualizarReporte(int $solicitudId, $estado)
    {
        DB::transaction(function () use ($solicitudId, $estado){
            DB::table('auditoria_computo')->insert([
                'id_solicitud' => $solicitudId,
                'estado' => $estado,
                'info_usuario' => json_encode([
                    'id' => session('id_usuario'),
                    'nombre' => session('nombre'),
                    'email' => session('email'),
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        session()->flash('success', "Reporte #{$solicitudId} actualizado correctamente.");
    }

    public function abrirModalBaja(int $reporteId): void
    {
        $this->resetValidation('motivoBaja');
        $this->reporteBajaId = $reporteId;
        $this->motivoBaja = '';
        $this->mostrarModalBaja = true;
    }

    public function cerrarModalBaja(): void
    {
        $this->mostrarModalBaja = false;
        $this->reporteBajaId = null;
        $this->motivoBaja = '';
        $this->resetValidation('motivoBaja');
    }

    public function solicitarBaja()
    {
        $this->validate([
            'reporteBajaId' => ['required'],
            'motivoBaja' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'motivoBaja.required' => 'Debes escribir el motivo de la baja.',
            'motivoBaja.min' => 'Escribe al menos 10 caracteres para explicar el motivo.',
            'motivoBaja.max' => 'El motivo no puede exceder los 255 caracteres.',
        ]);

        $reporteId = (int)$this->reporteBajaId;
        $motivo = $this->motivoBaja;
        $procesado = false;

        DB::transaction(function () use ($reporteId, $motivo, &$procesado){

            DB::table('bajas_equipos_computo')->insert([
                'id_reporte' => $reporteId,
                'descripcion' => $motivo,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            DB::table('auditoria_computo')->insert([
                'id_solicitud' => $reporteId,
                'estado' => 'solicitar baja',
                'info_usuario' => json_encode([
                    'id' => session('id_usuario'),
                    'nombre' => session('nombre'),
                    'email' => session('email'),
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $procesado = true;
        });

        if (!$procesado){
            session()->flash('error', "No se pudo procesar la solicitud de la baja.");
            $this->cerrarModalBaja();
            return;
        }

        $this->cerrarModalBaja();
        session()->flash('success', "Solicitud de baja realizada correctamente.");
    }
}
