<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GenerarReportesComputo extends Component
{
    // Globales
    public string|int $idLaboratorio;
    public $laboratorio;
    public string $buscador = '';

    // Computadora seleccionada y sus reportes
    public ?int $idComputadoraSeleccionada = null;
    public ?string $numeroComputadoraSeleccionada = null;
    public array $reportesComputadora = [];

    // Formulario de nuevo reporte
    public $tipo = 'hardware';
    public $descripcion = '';

    // Estado móvil del panel
    public $carritoAbierto = false;

    // Bloqueo Usuarios
    public $cantidadReportes = 0;
    public $limiteReportes = -1;

    public function mount(string|int $id)
    {
        $this->idLaboratorio = $id;

        $this->laboratorio = 
            DB::table('laboratorios as l')
            ->select(
                'l.id',
                'l.nombre',
                'l.tipo',
                'l.cantidad_computadoras',
                'l.slug'
            )
            ->where('l.id','=',$id)
            ->first()
        ; 

        $this->refrescarContadores();
    }

    protected function refrescarContadores()
    {
        $computadoras = 
            DB::table('computadoras as c')
            ->leftJoin('solicitudes_computo as s', function($join) {
                $join->on('s.id_computadora', '=', 'c.id')
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('auditoria_computo as a')
                            ->whereColumn('a.id_solicitud', 's.id')
                            ->where('a.estado', '=', 'completado');
                    });
            })
            ->select(
                'c.id',
                'c.numero_computadora',
                DB::raw('COUNT(s.id) as cantidad_reportes')
            )
            ->where('c.estado','=','activo')
            ->where('c.id_laboratorio', '=', $this->idLaboratorio)
            ->where('c.estado','=','activo')
            ->groupBy('c.id', 'c.numero_computadora')
            ->orderBy('c.id','ASC')
            ->get()
        ;

        $this->cantidadReportes = $computadoras->sum('cantidad_reportes');

        $configuracion = 
            DB::table("configuracion_avanzada as ca")
            ->select(
                "ca.limite_solicitudes_computo"
            )
            ->where('ca.id_institucion','=',session('id_institucion'))
            ->first()
        ;

        $this->limiteReportes = $configuracion->limite_solicitudes_computo ?? -1;
    }

    public function render()
    {
        if ($this->idComputadoraSeleccionada){
            $this->cargarReportesComputadora();
        }

        $computadoras = 
            DB::table('computadoras as c')
            ->leftJoin('solicitudes_computo as s', function($join) {
                $join->on('s.id_computadora', '=', 'c.id')
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('auditoria_computo as a')
                            ->whereColumn('a.id_solicitud', 's.id')
                            ->where('a.estado', '=', 'completado');
                    });
            })
            ->select(
                'c.id',
                'c.numero_computadora',
                DB::raw('COUNT(s.id) as cantidad_reportes')
            )
            ->where('c.estado','=','activo')
            ->where('c.id_laboratorio', '=', $this->idLaboratorio)
            ->when($this->buscador, function($query) {
                $query->where(function($q) {
                    $q->where('c.numero_computadora','ilike','%'.$this->buscador.'%');
                });
            })
            ->where('c.estado','=','activo')
            ->groupBy('c.id', 'c.numero_computadora')
            ->orderBy('c.id','ASC')
            ->get()
        ;

        return view('livewire.generar-reportes-computo', [
            'computadoras' => $computadoras
        ]);
    }

    public function seleccionarComputadora(int $id, string $numeroComputadora)
    {
        $this->idComputadoraSeleccionada = $id;
        $this->numeroComputadoraSeleccionada = $numeroComputadora;
        $this->carritoAbierto = true;

        $this->cargarReportesComputadora();
    }

    public function cargarReportesComputadora()
    {
        if (!$this->idComputadoraSeleccionada){
            $this->reportesComputadora = [];
            return;
        }

        $this->reportesComputadora = 
            DB::table('solicitudes_computo as s')
            ->leftJoin('auditoria_computo as a', function ($join){
                $join->on('s.id','=','a.id_solicitud')
                    ->whereRaw('a.id = (SELECT MAX(id) FROM auditoria_computo WHERE id_solicitud = s.id)');
            })
            ->select(
                's.id', 
                's.tipo', 
                's.descripcion', 
                'a.estado'
            )
            ->where('s.id_computadora','=',$this->idComputadoraSeleccionada)
            ->whereNotExists(function ($query){
                $query->select(DB::raw(1))
                    ->from('auditoria_computo as ac')
                    ->whereColumn('ac.id_solicitud','s.id')
                    ->where('ac.estado','=','completado');
            })
            ->orderByDesc('s.id')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'tipo' => $r->tipo,
                'descripcion' => $r->descripcion,
                'estado' => $r->estado,
            ])
            ->toArray()
        ;
    }

    public function enviarReporte()
    {
        $descLimpia = trim($this->descripcion);

        if ($descLimpia === ''){
            session()->flash('error', 'No se puede hacer un reporte sin descripción.');
            return;
        }

        if (mb_strlen($descLimpia) > 255){
            session()->flash('error', 'La descripción no puede exceder los 255 caracteres.');
            return;
        }

        if (!$this->idComputadoraSeleccionada){
            session()->flash('error', 'Debes seleccionar una computadora donde realizar el reporte.');
            return;
        }

        $this->refrescarContadores();

        if ($this->limiteReportes !== -1 && ($this->cantidadReportes + 1) > $this->limiteReportes){
            session()->flash('error', 'Has alcanzado el límite de reportes permitidos.');
            return;
        }

        DB::transaction(function () use ($descLimpia){
            DB::table('solicitudes_computo')->insert([
                'id_computadora' => $this->idComputadoraSeleccionada,
                'tipo' => $this->tipo,
                'descripcion' => $descLimpia,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->tipo = 'hardware';
        $this->descripcion = '';
        $this->buscador = '';
        $this->carritoAbierto = false;
        $this->cargarReportesComputadora();
        $this->refrescarContadores();

        session()->flash('success', '¡Reporte realizado con éxito!');
    }
}
