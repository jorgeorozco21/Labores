<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GestionReportesMateriales extends Component
{
    // Globales
    public $laboratorios;
    public $filtro = 'Sin Filtro';
    public $buscador = '';
    public $esComputo = false;
    public $laboratoriosPermitidos;

    // Modal descripcion
    public $mostrarModalDescripcion = false;
    public ?int $solicitudDescripcionId = null;
    public $descripcionModal = '';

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
            ->whereIn('l.tipo',['prestamos','mixto'])
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->get()
        ; 
    }

    public function render()
    {
        $reportes = 
            DB::table('reportes_materiales as r')
            ->join('inventarios as i','i.id','=','r.id_inventario')
            ->join('materiales as m','m.id','=','i.id_material')
            ->join('laboratorios as l','l.id','=','i.id_laboratorio')
            ->select(
                'r.id',
                'r.id_inventario',
                'm.nombre',
                'l.nombre as nombreLaboratorio',
                'r.cantidad',
                'r.descripcion',
                'r.created_at as fecha',
                DB::raw('(SELECT estado FROM auditoria_reportes_materiales
                    WHERE id_reporte = r.id 
                    ORDER BY id DESC LIMIT 1) as estado')
            )
            ->where('r.id_institucion','=',session('id_institucion'))
            ->where(function ($query) {
                $query->whereRaw('(SELECT estado FROM auditoria_reportes_materiales
                    WHERE id_reporte = r.id
                    ORDER BY id DESC LIMIT 1) NOT IN (?, ?)', ['recibido', 'sin reparacion'])
                    ->orWhereRaw('(SELECT estado FROM auditoria_reportes_materiales
                    WHERE id_reporte = r.id
                    ORDER BY id DESC LIMIT 1) IS NULL');
            })
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->where('l.id','=',(int)$this->filtro))
            ->when($this->buscador != '',fn ($query) => $query->where(function ($q){
                    $q->whereRaw('m.nombre ILIKE ?', ['%'.$this->buscador.'%'])->orWhereRaw('CAST(r.id AS TEXT) ILIKE ?', ['%'.$this->buscador.'%']);
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->orderByDesc('r.created_at')
            ->get()
        ;

        return view('livewire.gestion-reportes-materiales', [
            'reportes' => $reportes
        ]);
    }

    public function abrirModalDescripcion(int $reporteId)
    {
        $reporte = 
            DB::table('reportes_materiales as r')
            ->select(
                'r.id', 
                'r.descripcion'
            )
            ->where('r.id','=',$reporteId)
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

    public function actualizarReporte(int $reporteId, $estado)
    {
        DB::transaction(function () use ($reporteId, $estado){
            if ($estado == 'completado'){
                $reporte = DB::table('reportes_materiales')->where('id', '=', $reporteId)->lockForUpdate()->first();

                $cantidad = (int) $reporte->cantidad;

                DB::table('inventarios')
                ->where('id','=',$reporte->id_inventario)
                ->update([
                    'cantidad_disponible' => DB::raw("cantidad_disponible + {$cantidad}"),
                    'updated_at' => now(),
                ]);
            }

            DB::table('auditoria_reportes_materiales')->insert([
                'id_reporte' => $reporteId,
                'info_usuario' => json_encode([
                    'id' => session('id_usuario'),
                    'nombre' => session('nombre'),
                    'email' => session('email'),
                ]),
                'estado' => $estado,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        });

        session()->flash('success', "Reporte #{$reporteId} actualizado correctamente.");
    }
}
