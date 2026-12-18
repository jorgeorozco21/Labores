<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AnalisisDatosExport;

class AnalisisDatos extends Component
{
    // Globales
    public $tipoAnalisis = '';
    public ?string $laboratorioId = null;
    public array $datosGraficas = [];
    public array $laboratoriosDisponibles = [];

    public function render()
    {
        return view('livewire.analisis-datos');
    }

    public function updatedTipoAnalisis(string $value)
    {
        $this->laboratorioId = null;
        $this->laboratoriosDisponibles = [];

        if ($this->requiereLaboratorioComputo($value)) {
            $this->laboratoriosDisponibles = DB::table('laboratorios')
                ->select('id', 'nombre')
                ->whereIn('tipo', ['computo','mixto'])
                ->where('id_institucion', session('id_institucion'))
                ->orderBy('nombre')
                ->get()
                ->all();

            $this->laboratorioId = isset($this->laboratoriosDisponibles[0]) ? (string) $this->laboratoriosDisponibles[0]->id : null;
        } elseif ($this->requiereLaboratorioPrestamos($value)) {
            $this->laboratoriosDisponibles = DB::table('laboratorios')
                ->select('id', 'nombre')
                ->whereIn('tipo', ['prestamos','mixto'])
                ->where('id_institucion', session('id_institucion'))
                ->orderBy('nombre')
                ->get()
                ->all();

            $this->laboratorioId = isset($this->laboratoriosDisponibles[0]) ? (string) $this->laboratoriosDisponibles[0]->id : null;
        }
    }

    public function generarAnalisis()
    {
        if ($this->tipoAnalisis === '' || $this->tipoAnalisis === 'Sin Filtro'){
            $this->datosGraficas = [];
            $this->dispatch('graficas-actualizadas', datos: []);
            return;
        }

        $this->datosGraficas = $this->obtenerDatos(10);

        $this->dispatch('graficas-actualizadas', datos: $this->datosGraficas);
    }

    public function exportarExcel()
    {
        if ($this->tipoAnalisis === '' || $this->tipoAnalisis === 'Sin Filtro'){
            return;
        }

        $datosCompletos = $this->obtenerDatos(null);

        return Excel::download(new AnalisisDatosExport($datosCompletos, $this->tipoAnalisis), "analisis-{$this->tipoAnalisis}-" . now()->format('Y-m-d') . ".xlsx");
    }

    private function obtenerDatos(?int $limite = 10): array
    {
        $id = $this->laboratorioId;

        return match ($this->tipoAnalisis) {
            'errores-computo' => $this->erroresComunesComputo($id),
            'computadoras-inactivas' => $this->laboratoriosConMasComputadorasInactivas($limite),
            'estados-computadoras' => $this->estadosComputadoras($id),
            'distribucion-materiales' => $this->distribucionMateriales($id),
            'materiales-mas-reportes' => $this->materialesConMasReportes($id, $limite),
            'distribucion-tipos-usuario' => $this->distribucionTiposUsuario(),
            'distribucion-tipos-laboratorios' => $this->distribucionTiposLaboratorios(),
            'distribucion-equipos-computo' => $this->cantidadEquiposComputo($limite),
            'laboratorios-mas-menos-solicitudes' => $this->laboratoriosPrestamosMasMenosSolicitudes($limite),
            'laboratorios-mas-menos-reportes' => $this->laboratoriosComputoMasMenosSolicitudes($limite),
            'materiales-mas-menos-solicitados' => $this->materialesMasMenosSolicitados($limite),
            'materiales-mas-menos-solicitados-laboratorio' => $this->materialesMasMenosSolicitadosLaboratorio($id, $limite),
            'computadoras-mas-fallas' => $this->computadorasMasFallas($id, $limite),
            default => [],
        };
    }

    protected function requiereLaboratorioComputo(string $tipo)
    {
        return in_array($tipo, [
            'errores-computo',
            'estados-computadoras',
            'computadoras-mas-fallas',
        ], true);
    }

    protected function requiereLaboratorioPrestamos(string $tipo)
    {
        return in_array($tipo, [
            'distribucion-materiales',
            'materiales-mas-reportes',
            'materiales-mas-menos-solicitados-laboratorio',
        ], true);
    }

    protected function erroresComunesComputo(?string $id)
    {
        $datos = 
            DB::table('solicitudes_computo as s')
            ->join('computadoras as c', 'c.id','=','s.id_computadora')
            ->select('s.tipo', DB::raw('count(s.id) as cantidad'))
            ->where('c.id_laboratorio', $id)
            ->groupBy('s.tipo')
            ->get()
        ;

        return [
            'labels' => $datos->pluck('tipo')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#7B1FA3',
            'graficos' => [
                'pastel' => 'Distribución de Errores',
                'barras' => 'Cantidad de Errores por Tipo',
            ],
        ];
    }

    protected function laboratoriosConMasComputadorasInactivas(?int $limite = 10) : array
    {
        $datos = 
            DB::table('laboratorios as l')
            ->leftJoin('computadoras as c', function ($join) {
                $join->on('c.id_laboratorio','=','l.id')
                    ->where('c.estado','=','inactivo');
            })
            ->select(
                'l.nombre',
                DB::raw('CAST(COUNT(c.id) AS INTEGER) as cantidad')
            )
            ->whereIn('l.tipo',['computo','mixto'])
            ->where('l.id_institucion','=',session('id_institucion'))
            ->groupBy('l.id','l.nombre')
            ->orderByDesc('cantidad')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'labels' => $datos->pluck('nombre')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#E53935',
            'graficos' => [
                'barras' => 'Cantidad de Computadoras Inactivas por Laboratorio',
            ],
        ];
    }

    protected function estadosComputadoras(?string $id)
    {
        $datos = 
            DB::table('computadoras as c')
            ->select(
                'c.estado',
                DB::raw('CAST(COUNT(*) AS INTEGER) as cantidad')
            )
            ->where('c.id_laboratorio','=',$id)
            ->groupBy('c.estado')
            ->get()
        ;

        return [
            'labels' => $datos->pluck('estado')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#7B1FA3',
            'graficos' => [
                'barras' => 'Cantidad de Computadoras Activas e Inactivas',
                'pastel' => 'Distribución de Computadoras Activas e Inactivas',
            ],
        ];
    }

    protected function distribucionMateriales(?string $id)
    {
        $datos = 
            DB::table('inventarios as i')
            ->join('materiales as m','m.id','=','i.id_material')
            ->select(
                'm.nombre',
                DB::raw('CAST(SUM(i.cantidad_total) AS INTEGER) as cantidad')
            )
            ->where('i.id_laboratorio','=',$id)
            ->groupBy('m.id','m.nombre')
            ->orderBy('cantidad','asc')
            ->get()
        ;

        return [
            'labels' => $datos->pluck('nombre')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#7B1FA3',
            'graficos' => [
                'barras' => 'Cantidad de Materiales en el Laboratorio',
                'pastel' => 'Distribución de Cantidad de Materiales',
            ],
        ];
    }

    protected function materialesConMasReportes(?string $id , ?int $limite = 10) : array
    {
        $datos = 
            DB::table('reportes_materiales as r')
            ->join('inventarios as i','i.id','=','r.id_inventario')
            ->join('materiales as m','m.id','=','i.id_material')
            ->select(
                'm.nombre',
                DB::raw('CAST(COUNT(r.id) AS INTEGER) as cantidad')
            )
            ->where('i.id_laboratorio','=',$id)
            ->groupBy('m.nombre')
            ->orderBy('cantidad', 'desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'labels' => $datos->pluck('nombre')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#7B1FA3',
            'graficos' => [
                'barras' => 'Materiales con mas reportes de fallas',
            ],
        ];
    }

    protected function distribucionTiposLaboratorios()
    {
        $datos = 
            DB::table('laboratorios as l')
            ->select(
                'l.tipo',
                DB::raw('CAST(COUNT(*) AS INTEGER) as cantidad')
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->groupBy('l.tipo')
            ->get()
        ;

        return [
            'labels' => $datos->pluck('tipo')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#7B1FA3',
            'graficos' => [
                'barras' => 'Distribución de Laboratorios por Tipo',
                'pastel' => 'Distribución de Laboratorios por Tipo',
            ],
        ];
    }

    protected function cantidadEquiposComputo(?int $limite = 10) : array
    {
        $menos = 
            DB::table('laboratorios as l')
            ->join('computadoras as c','c.id_laboratorio','=','l.id')
            ->select('l.nombre', DB::raw('count(*) as cantidad'))
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['computo','mixto'])
            ->where('c.estado','=','activo')
            ->groupBy('l.id','l.nombre')
            ->orderBy('cantidad','asc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        $mas = 
            DB::table('laboratorios as l')
            ->join('computadoras as c','c.id_laboratorio','=','l.id')
            ->select('l.nombre', DB::raw('count(*) as cantidad'))
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['computo','mixto'])
            ->where('c.estado','=','activo')
            ->groupBy('l.id','l.nombre')
            ->orderBy('cantidad','desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'dosGraficos' => true,
            'menos' => [
                'labels' => $menos->pluck('nombre')->values()->all(),
                'series' => $menos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Laboratorios con Menos Equipos de Cómputo'],
            ],
            'mas' => [
                'labels' => $mas->pluck('nombre')->values()->all(),
                'series' => $mas->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Laboratorios con Más Equipos de Cómputo'],
            ],
        ];
    }

    protected function laboratoriosPrestamosMasMenosSolicitudes(?int $limite = 10) : array
    {
        $menos = 
            DB::table('laboratorios as l')
            ->leftJoin('solicitudes as s', function ($join) {
                $join->on(
                    DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),
                    '=',
                    'l.id'
                );
            })
            ->select('l.nombre', DB::raw('CAST(COUNT(s.id) AS INTEGER) as cantidad'))
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['prestamos','mixto'])
            ->groupBy('l.id','l.nombre')
            ->orderBy('cantidad','asc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        $mas = 
            DB::table('laboratorios as l')
            ->leftJoin('solicitudes as s', function ($join) {
                $join->on(
                    DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),
                    '=',
                    'l.id'
                );
            })
            ->select('l.nombre', DB::raw('CAST(COUNT(s.id) AS INTEGER) as cantidad'))
            ->where('l.id_institucion', '=', session('id_institucion'))
            ->whereIn('l.tipo',['prestamos','mixto'])
            ->groupBy('l.id','l.nombre')
            ->orderBy('cantidad','desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'dosGraficos' => true,
            'menos' => [
                'labels' => $menos->pluck('nombre')->values()->all(),
                'series' => $menos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Laboratorios con Menos Solicitudes de Préstamo'],
            ],
            'mas' => [
                'labels' => $mas->pluck('nombre')->values()->all(),
                'series' => $mas->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Laboratorios con Más Solicitudes de Préstamo'],
            ],
        ];
    }

    protected function laboratoriosComputoMasMenosSolicitudes(?int $limite = 10) : array
    {
        $menos = 
            DB::table('laboratorios as l')
            ->leftJoin('computadoras as c','c.id_laboratorio','=','l.id')
            ->leftJoin('solicitudes_computo as s','s.id_computadora','=','c.id')
            ->select('l.nombre', DB::raw('CAST(COUNT(s.id) AS INTEGER) as cantidad'))
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['computo','mixto'])
            ->groupBy('l.id','l.nombre')
            ->orderBy('cantidad','asc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        $mas = 
            DB::table('laboratorios as l')
            ->leftJoin('computadoras as c', 'c.id_laboratorio','=','l.id')
            ->leftJoin('solicitudes_computo as s', 's.id_computadora','=','c.id')
            ->select('l.nombre', DB::raw('CAST(COUNT(s.id) AS INTEGER) as cantidad'))
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['computo','mixto'])
            ->groupBy('l.id','l.nombre')
            ->orderBy('cantidad','desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'dosGraficos' => true,
            'menos' => [
                'labels' => $menos->pluck('nombre')->values()->all(),
                'series' => $menos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Laboratorios con Menos Reportes de Computo'],
            ],
            'mas' => [
                'labels' => $mas->pluck('nombre')->values()->all(),
                'series' => $mas->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Laboratorios con Más Reportes de Computo'],
            ],
        ];
    }

    protected function materialesMasMenosSolicitados(?int $limite = 10) : array
    {
        $menos = 
            DB::table('solicitudes as s')
            ->join('laboratorios as l', function ($join) {
                $join->on(
                    DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),
                    '=',
                    'l.id'
                );
            })
            ->crossJoin(DB::raw("jsonb_array_elements(s.info_material) as m"))
            ->select(
                DB::raw("m->>'nombre' as nombre"),
                DB::raw("CAST(SUM(CAST(m->>'cantidad' AS INTEGER)) AS INTEGER) as cantidad")
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['prestamos','mixto'])
            ->groupBy(DB::raw("m->>'nombre'"))
            ->orderBy('cantidad', 'asc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        $mas = 
            DB::table('solicitudes as s')
            ->join('laboratorios as l', function ($join) {
                $join->on(
                    DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),
                    '=',
                    'l.id'
                );
            })
            ->crossJoin(DB::raw("jsonb_array_elements(s.info_material) as m"))
            ->select(
                DB::raw("m->>'nombre' as nombre"),
                DB::raw("CAST(SUM(CAST(m->>'cantidad' AS INTEGER)) AS INTEGER) as cantidad")
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereIn('l.tipo',['prestamos','mixto'])
            ->groupBy(DB::raw("m->>'nombre'"))
            ->orderBy('cantidad', 'desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'dosGraficos' => true,
            'menos' => [
                'labels' => $menos->pluck('nombre')->values()->all(),
                'series' => $menos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Materiales Menos Solicitados en la Institución'],
            ],
            'mas' => [
                'labels' => $mas->pluck('nombre')->values()->all(),
                'series' => $mas->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Materiales Más Solicitados en la Institución'],
            ],
        ];
    }

    protected function materialesMasMenosSolicitadosLaboratorio(?string $id, ?int $limite = 10) : array
    {
        $menos = 
            DB::table('solicitudes as s')
            ->crossJoin(DB::raw("jsonb_array_elements(s.info_material) as m"))
            ->select(
                DB::raw("m->>'nombre' as nombre"),
                DB::raw("CAST(SUM(CAST(m->>'cantidad' AS INTEGER)) AS INTEGER) as cantidad")
            )
            ->where(DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),'=',$id)
            ->groupBy(DB::raw("m->>'nombre'"))
            ->orderBy('cantidad', 'asc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        $mas = 
            DB::table('solicitudes as s')
            ->crossJoin(DB::raw("jsonb_array_elements(s.info_material) as m"))
            ->select(
                DB::raw("m->>'nombre' as nombre"),
                DB::raw("CAST(SUM(CAST(m->>'cantidad' AS INTEGER)) AS INTEGER) as cantidad")
            )
            ->where(DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),'=',$id)
            ->groupBy(DB::raw("m->>'nombre'"))
            ->orderBy('cantidad', 'desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'dosGraficos' => true,
            'menos' => [
                'labels' => $menos->pluck('nombre')->values()->all(),
                'series' => $menos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Materiales con Menos Solicitudes en el Laboratorio'],
            ],
            'mas' => [
                'labels' => $mas->pluck('nombre')->values()->all(),
                'series' => $mas->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
                'color' => '#7B1FA3',
                'graficos' => ['barras' => 'Materiales con Más Solicitudes en el Laboratorio'],
            ],
        ];
    }

    protected function computadorasMasFallas(?string $id, ?int $limite = 10) : array
    {
        $datos = 
            DB::table('computadoras as c')
            ->join('solicitudes_computo as s', 's.id_computadora', '=', 'c.id')
            ->select(
                'c.numero_computadora as nombre',
                DB::raw('count(s.id) as cantidad')
            )
            ->where('c.id_laboratorio','=',$id)
            ->groupBy('c.id', 'c.numero_computadora')
            ->orderBy('cantidad', 'desc')
            ->when($limite, fn ($query) => $query->limit($limite))
            ->get()
        ;

        return [
            'labels' => $datos->pluck('nombre')->values()->all(),
            'series' => $datos->pluck('cantidad')->map(fn ($v) => (int) $v)->values()->all(),
            'color' => '#7B1FA3',
            'graficos' => [
                'barras' => 'Computadoras con Más Fallas Reportadas',
                'pastel' => 'Distribución de Fallas por Computadora',
            ],
        ];
    }
}
