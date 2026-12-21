<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GestionMantenimientoReportesMateriales extends Component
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

    // Modal baja
    public $mostrarModalBajaMaterial = false;
    public ?int $materialBajaId = null;
    public $materialBajaNombre = '';
    public int $cantidadBaja = 1;
    public ?int $stockMaximoMaterial = null;
    public $motivoBajaMaterial = '';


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
            ->whereRaw('
                (SELECT estado FROM auditoria_reportes_materiales
                WHERE id_reporte = r.id 
                ORDER BY id DESC LIMIT 1) NOT IN (?, ?, ?, ?)
                OR 
                (SELECT estado FROM auditoria_reportes_materiales
                WHERE id_reporte = r.id 
                ORDER BY id DESC LIMIT 1) IS NULL
            ', ['reparado', 'recibido', 'sin reparacion','solicitar baja'])
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->where('l.id','=',(int)$this->filtro))
            ->when($this->buscador != '',fn ($query) => $query->where(function ($q){
                    $q->whereRaw('m.nombre ILIKE ?', ['%'.$this->buscador.'%'])->orWhereRaw('CAST(r.id AS TEXT) ILIKE ?', ['%'.$this->buscador.'%']);
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->orderByDesc('r.created_at')
            ->get()
        ;

        return view('livewire.gestion-mantenimiento-reportes-materiales', [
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

    public function abrirModalBajaMaterial(int $materialId, string $nombreMaterial, ?int $stockMaximo = null)
    {
        $this->resetValidation(['cantidadBaja', 'motivoBajaMaterial']);
        $this->materialBajaId = $materialId;
        $this->materialBajaNombre = $nombreMaterial;
        $this->stockMaximoMaterial = $stockMaximo;
        $this->cantidadBaja = 1;
        $this->motivoBajaMaterial = '';
        $this->mostrarModalBajaMaterial = true;
    }

    public function incrementarCantidadBaja()
    {
        if (!is_null($this->stockMaximoMaterial) && $this->cantidadBaja >= $this->stockMaximoMaterial){
            return;
        }

        $this->cantidadBaja++;
    }

    public function decrementarCantidadBaja()
    {
        if ($this->cantidadBaja <= 1){
            return;
        }

        $this->cantidadBaja--;
    }

    public function updatedCantidadBaja($value)
    {
        $numero = max(1, (int)$value);

        if (!is_null($this->stockMaximoMaterial)){
            $numero = min($numero, $this->stockMaximoMaterial);
        }

        $this->cantidadBaja = $numero;
    }

    public function solicitarBaja()
    {
        $reglasCantidad = ['required', 'integer', 'min:1'];
        if (!is_null($this->stockMaximoMaterial)){
            $reglasCantidad[] = 'max:' . $this->stockMaximoMaterial;
        }

        $this->validate([
            'materialBajaId' => ['required', 'integer'],
            'cantidadBaja' => $reglasCantidad,
            'motivoBajaMaterial' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'cantidadBaja.required' => 'Indica la cantidad de materiales.',
            'cantidadBaja.integer' => 'La cantidad debe ser un número entero.',
            'cantidadBaja.min' => 'La cantidad debe ser al menos 1.',
            'cantidadBaja.max' => 'La cantidad no puede superar el máximo permitido (:max).',
            'motivoBajaMaterial.required' => 'Debes escribir el motivo de la baja.',
            'motivoBajaMaterial.min' => 'Escribe al menos 10 caracteres para explicar el motivo.',
            'motivoBajaMaterial.max' => 'El motivo no puede exceder los 255 caracteres.',
        ]);

        $reporteId = (int)$this->materialBajaId;
        $motivo = $this->motivoBajaMaterial;
        $procesado = false;

        DB::transaction(function () use ($reporteId, $motivo, &$procesado){

            DB::table('bajas_materiales')->insert([
                'id_reporte' => $reporteId,
                'descripcion' => $motivo,
                'cantidad' => $this->cantidadBaja,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            DB::table('auditoria_reportes_materiales')->insert([
                'id_reporte' => $reporteId,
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
            $this->cerrarModalBajaMaterial();
            return;
        }

        $this->cerrarModalBajaMaterial();
        session()->flash('success', "Solicitud de baja realizada correctamente.");
    }

    public function cerrarModalBajaMaterial()
    {
        $this->mostrarModalBajaMaterial = false;
        $this->materialBajaId = null;
        $this->materialBajaNombre = '';
        $this->stockMaximoMaterial = null;
        $this->cantidadBaja = 1;
        $this->motivoBajaMaterial = '';
        $this->resetValidation(['cantidadBaja', 'motivoBajaMaterial']);
    }
}
