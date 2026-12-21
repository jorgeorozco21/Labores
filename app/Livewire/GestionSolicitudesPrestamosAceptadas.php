<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GestionSolicitudesPrestamosAceptadas extends Component
{
    // Globales
    public $laboratorios;
    public $infoUsuario;
    public $filtro = 'Sin Filtro';
    public $buscador = '';
    public $esComputo = false;
    public $laboratoriosPermitidos;

    // Modal Materiales
    public $mostrarModalMateriales = false;
    public ?int $solicitudModalId = null;
    public array $materialesModal = [];

    // Modal Completar (Devolución / Recibido)
    public $mostrarModalCompletar = false;
    public ?int $solicitudCompletarId = null;
    public array $materialesCompletar = [];
    public array $materialesSeleccionadosCompletar = [];
    public $requiereNotas = false;
    public $notasCompletar = '';

    // Modal Reportar Material
    public $mostrarModalReporte = false;
    public array $solicitudesEnPrestamo = [];
    public $idSolicitudReporte = '';
    public array $materialesSolicitudReporte = [];
    public $materialReporteNombre = '';
    public ?int $idInventarioReporte = null;
    public int $cantidadMaximaReporte = 0;
    public int $cantidadReporte = 1;
    public $descripcionReporte = '';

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
            ->whereIn('l.tipo', ['prestamos', 'mixto'])
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->get()
        ;
    }

    public function render()
    {
        $solicitudes = 
            DB::table('solicitudes as s')
            ->join('auditoria as a', function($join) {
                $join->on('s.id','=','a.id_solicitud')
                    ->whereRaw('a.id = (SELECT MAX(id) FROM auditoria WHERE id_solicitud = s.id)');
            })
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
                's.info_material',
                'a.estado'
            )
            ->where('a.estado','!=','recibido')
            ->where('l.id_institucion', '=', session('id_institucion'))
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->whereRaw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER) = ?", [(int) $this->filtro]))
            ->when($this->buscador !== '', fn ($query) => $query->where(function ($q){
                    $q->whereRaw("CAST(s.id AS TEXT) ILIKE ?", '%'.$this->buscador.'%')
                        ->orWhereRaw("s.info_usuario->>'nombre' ILIKE ?", '%'.$this->buscador.'%');
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->orderByDesc('s.created_at')
            ->get()
        ;

        return view('livewire.gestion-solicitudes-prestamos-aceptadas', [
            'solicitudes' => $solicitudes
        ]);
    }

    protected function obtenerMaterialesDecodificados(int $solicitudId)
    {
        $solicitud = DB::table('solicitudes')->select('info_material')->where('id','=',$solicitudId)->first();

        return is_string($solicitud->info_material) ? (json_decode($solicitud->info_material, true) ?? []) : (array) $solicitud->info_material;
    }

    public function abrirModalMateriales($solicitudId)
    {
        $this->materialesModal = $this->obtenerMaterialesDecodificados($solicitudId);
        $this->solicitudModalId = $solicitudId;
        $this->mostrarModalMateriales = true;
    }

    public function cerrarModalMateriales()
    {
        $this->mostrarModalMateriales = false;
        $this->solicitudModalId = null;
        $this->materialesModal = [];
    }

    public function cambiarEstado(int $solicitudId, string $nuevoEstado)
    {
        if ($nuevoEstado === 'recibido'){
            $this->abrirModalCompletar($solicitudId);
            return;
        }

        DB::transaction(function () use ($solicitudId, $nuevoEstado){
            DB::table('auditoria')->insert([
                'id_solicitud' => $solicitudId,
                'estado' => $nuevoEstado,
                'info_usuario' => json_encode($this->infoUsuario),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->buscador = '';
        $this->filtro = 'Sin Filtro';
        
        session()->flash('success', "Solicitud #{$solicitudId} actualizada correctamente.");
    }

    public function completarSolicitud()
    {
        if (!$this->solicitudCompletarId){
            return;
        }

        $totalMateriales = count($this->materialesCompletar);
        $totalMarcados = count($this->materialesSeleccionadosCompletar);
        $notasLimpias = trim($this->notasCompletar);

        if ($totalMarcados !== $totalMateriales){
            if (!$this->requiereNotas){
                $this->requiereNotas = true;
                session()->flash('error', 'Indica en notas por qué no todos los materiales están marcados.');
                return;
            }

            if ($notasLimpias === '') {
                session()->flash('error', 'Tienes que indicar por qué no todos los materiales están marcados. Si fue por error, marca todos y guarda sin notas.');
                return;
            }
        }else{
            $this->requiereNotas = false;
        }

        $solicitudId = $this->solicitudCompletarId;
        $seleccionados = collect($this->materialesSeleccionadosCompletar)->map(fn ($id) => (string) $id)->unique()->values()->all();
        $huboIncompletos = $totalMarcados !== $totalMateriales;

        DB::transaction(function () use ($solicitudId, $seleccionados, $notasLimpias, $huboIncompletos){
            $solicitud = DB::table('solicitudes')->where('id', '=', $solicitudId)->lockForUpdate()->first();

            $infoSol = is_string($solicitud->info_usuario) ? (json_decode($solicitud->info_usuario, true) ?? []) : (array) ($solicitud->info_usuario ?? []);

            $materiales = is_string($solicitud->info_material) ? (json_decode($solicitud->info_material, true) ?? []) : (array) ($solicitud->info_material ?? []);

            $idLab = $infoSol['idLaboratorio'];

            $noSeleccionadosRetornables = [];
            $materialesRestantesSolicitud = [];

            foreach ($materiales as $m){
                $esRetornable = $m['tipo_devolucion'] == 'retornable';
                $idMat = (string)$m['id'];
                $cantMat = (int)$m['cantidad'];

                if ($esRetornable) {
                    if (in_array($idMat, $seleccionados, true)){
                        if ($cantMat > 0){
                            DB::table('inventarios')
                                ->where('id','=',$m['id'])
                                ->when($idLab, fn ($q) => $q->where('id_laboratorio','=',$idLab))
                                ->increment('cantidad_disponible', $cantMat);
                        }
                        $materialesRestantesSolicitud[] = $m;
                    }else{
                        $noSeleccionadosRetornables[] = $m;
                    }
                }else{
                    $materialesRestantesSolicitud[] = $m;
                }
            }

            if ($huboIncompletos){
                DB::table('solicitudes')->where('id', '=', $solicitudId)->update(['info_material' => json_encode($materialesRestantesSolicitud), 'updated_at' => now()]);

                DB::table('historial_usuarios')->insert([
                    'id_solicitud' => $solicitudId,
                    'info_usuario' => json_encode($infoSol),
                    'info_auditoria' => json_encode($this->infoUsuario),
                    'info_material' => json_encode($noSeleccionadosRetornables),
                    'estado' => 'pendiente',
                    'descripcion' => $notasLimpias,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('auditoria')->insert([
                'id_solicitud' => $solicitudId,
                'estado' => 'recibido',
                'info_usuario' => json_encode($this->infoUsuario),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->cerrarModalCompletar();
        $this->buscador = '';
        $this->filtro = 'Sin Filtro';
        session()->flash('success', 'Solicitud actualizada correctamente.');
    }

    public function abrirModalCompletar(int $solicitudId)
    {
        $this->solicitudCompletarId = $solicitudId;
        $this->materialesCompletar = $this->obtenerMaterialesDecodificados($solicitudId);
        $this->materialesCompletar = collect($this->materialesCompletar)->filter(fn ($m) => strtolower((string) ($m['tipo_devolucion'] ?? '')) === 'retornable')->values()->all();
        $this->materialesSeleccionadosCompletar = [];
        $this->requiereNotas = false;
        $this->notasCompletar = '';
        $this->mostrarModalCompletar = true;
    }

    public function cerrarModalCompletar()
    {
        $this->mostrarModalCompletar = false;
        $this->solicitudCompletarId = null;
        $this->materialesCompletar = [];
        $this->materialesSeleccionadosCompletar = [];
        $this->requiereNotas = false;
        $this->notasCompletar = '';
    }

    public function abrirModalReporte()
    {
        $this->reiniciarFormularioReporte();

        $this->solicitudesEnPrestamo = DB::table('solicitudes as s')
            ->join('auditoria as a', function ($join){
                $join->on('s.id','=','a.id_solicitud')->whereRaw('a.id = (SELECT MAX(id) FROM auditoria WHERE id_solicitud = s.id)');
            })
            ->join('laboratorios as l',function ($join){
                $join->on(DB::raw("CAST(s.info_usuario->>'idLaboratorio' AS INTEGER)"),'=','l.id');
            })
            ->select('s.id')
            ->where('a.estado','=','en prestamo')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->orderByDesc('s.id')
            ->get()
            ->map(fn ($row) => ['id' => $row->id])
            ->toArray();

        $this->idSolicitudReporte = (string) ($this->solicitudesEnPrestamo[0]['id'] ?? '');
        $this->mostrarModalReporte = true;
    }

    public function cerrarModalReporte()
    {
        $this->reiniciarFormularioReporte();
        $this->mostrarModalReporte = false;
    }

    protected function reiniciarFormularioReporte()
    {
        $this->solicitudesEnPrestamo = [];
        $this->idSolicitudReporte = '';
        $this->materialesSolicitudReporte = [];
        $this->materialReporteNombre = '';
        $this->idInventarioReporte = null;
        $this->cantidadMaximaReporte = 0;
        $this->cantidadReporte = 1;
        $this->descripcionReporte = '';
    }

    public function buscarMaterialesSolicitudReporte()
    {
        if ($this->idSolicitudReporte === ''){
            return;
        }

        $this->materialesSolicitudReporte = $this->obtenerMaterialesDecodificados((int) $this->idSolicitudReporte);
        $this->materialReporteNombre = $this->materialesSolicitudReporte[0]['nombre'];
        $this->idInventarioReporte = null;
        $this->cantidadMaximaReporte = 0;
        $this->cantidadReporte = 1;
        $this->descripcionReporte = '';
    }

    public function seleccionarMaterialReporte()
    {
        $encontrado = collect($this->materialesSolicitudReporte)->first(fn ($m) => ($m['nombre'] ?? '') === $this->materialReporteNombre);

        $this->cantidadMaximaReporte = (int) ($encontrado['cantidad'] ?? 1);
        $this->idInventarioReporte = isset($encontrado['id']) ? (int) $encontrado['id'] : null;
        $this->cantidadReporte = 1;
        $this->descripcionReporte = '';
    }

    public function incrementarCantidadReporte()
    {
        if ($this->cantidadReporte < $this->cantidadMaximaReporte){
            $this->cantidadReporte++;
        }
    }

    public function decrementarCantidadReporte()
    {
        if ($this->cantidadReporte > 1){
            $this->cantidadReporte--;
        }
    }

    public function enviarReporteMaterial()
    {
        $descripcionLimpia = trim($this->descripcionReporte);

        if ($descripcionLimpia === ''){
            session()->flash('error', 'No puedes generar un reporte sin descripción.');
            return;
        }

        if (!$this->idSolicitudReporte || $this->materialReporteNombre === ''){
            session()->flash('error', 'Selecciona una solicitud y un material para reportar.');
            return;
        }

        $solicitudId = (int)$this->idSolicitudReporte;
        $cantidadAReportar = $this->cantidadReporte;
        $materialNombre = $this->materialReporteNombre;
        $idInventario = $this->idInventarioReporte;

        DB::transaction(function () use ($solicitudId, $materialNombre, $idInventario, $cantidadAReportar, $descripcionLimpia){
            $solicitud = 
                DB::table('solicitudes')
                ->where('id','=',$solicitudId)
                ->lockForUpdate()
                ->first()
            ;

            $materiales = is_string($solicitud->info_material) ? (json_decode($solicitud->info_material, true) ?? []) : (array) ($solicitud->info_material ?? []);

            $actualizados = [];
            foreach ($materiales as $m) {
                if (($m['nombre'] ?? '') === $materialNombre){
                    $restante = (int)($m['cantidad'] ?? 0) - $cantidadAReportar;
                    if ($restante > 0){
                        $m['cantidad'] = $restante;
                        $actualizados[] = $m;
                    }
                } else {
                    $actualizados[] = $m;
                }
            }

            $actualizados = array_values($actualizados);

            DB::table('solicitudes')->where('id','=',$solicitudId)->update(['info_material' => json_encode(array_values($actualizados)), 'updated_at' => now()]);

            DB::table('reportes_materiales')->insert([
                'id_inventario' => $idInventario,
                'descripcion' => $descripcionLimpia,
                'cantidad' => $cantidadAReportar,
                'info_usuario' => json_encode($this->infoUsuario),
                'id_institucion' => session('id_institucion'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (count($actualizados) === 0){
                DB::table('solicitudes')->where('id','=',$solicitudId)->delete();
            }else{
                DB::table('solicitudes')->where('id','=',$solicitudId)->update(['info_material' => json_encode($actualizados), 'updated_at' => now()]);
            }
        });

        $this->cerrarModalReporte();
        $this->buscador = '';
        $this->filtro = 'Sin Filtro';
        session()->flash('success', 'Reporte generado correctamente.');
    }
}
