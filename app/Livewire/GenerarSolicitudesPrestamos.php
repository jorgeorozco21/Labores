<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

use App\Models\Inventario;
use App\Models\Solicitud;

class GenerarSolicitudesPrestamos extends Component
{
    // Globales
    public int|string $idLaboratorio;
    public $esVistaMateriales = false;
    public $laboratorio;
    public $grupo;
    public $buscador = '';

    // Solicitud
    public array $materialesSeleccionados = [];
    
    // Bloqueo Usuarios
    public $cantidadSolicitudes = 0;
    public $limiteSolicitudes = -1;

    // Estado móvil del carrito
    public $carritoAbierto = false;

    public function mount(int|string $id)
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

        $this->grupo = 
            DB::table('grupos as g')
            ->select(
                'g.nombre'
            )
            ->where('g.id','=',session('id_grupo'))
            ->first()
        ;

        $this->refrescarContadores();
    }

    protected function refrescarContadores()
    {
        $this->cantidadSolicitudes = 
            DB::table('solicitudes as s')
            ->leftJoin('auditoria as a', function ($join) {
                $join->on('s.id','=','a.id_solicitud')
                    ->whereRaw('a.id = (SELECT MAX(id) FROM auditoria WHERE id_solicitud = s.id)');
            })
            ->where(function ($query) {
                $query->where('a.estado','!=','recibido')
                    ->orWhereNull('a.estado');
            })
            ->whereRaw("s.info_usuario->>'idLaboratorio' = ?", [(string) $this->idLaboratorio])
            ->whereRaw("s.info_usuario->>'id' = ?", [(string) session('id_usuario')])
            ->count()
        ;

        $config = 
            DB::table('configuracion_avanzada as ca')
            ->select('ca.limite_solicitudes_prestamos')
            ->where('ca.id_institucion','=',session('id_institucion'))
            ->first()
        ;

        $this->limiteSolicitudes = $config?->limite_solicitudes_prestamos ?? -1;
    }

    public function render()
    {
        $materiales = 
            DB::table('inventarios as i')
            ->join('materiales as m','m.id','=','i.id_material')
            ->select(
                'i.id',
                'm.nombre',
                'm.descripcion',
                'm.tipo_prestamo',
                'm.tipo_devolucion',
                'i.cantidad_disponible',
                'i.cantidad_total',
            )
            ->where('i.id_laboratorio','=',$this->idLaboratorio)
            ->when($this->buscador, function ($query){
                $palabras = array_filter(explode(' ',trim($this->buscador)));

                $query->where(function ($queryBuscador) use ($palabras){
                    foreach ($palabras as $palabra) {
                        $queryBuscador->orWhere('m.nombre','ilike','%'.$palabra.'%');
                    }
                });
            })
            ->orderBy('m.nombre')
            ->get();
        ;

        foreach ($materiales as $mat){
            if (isset($this->materialesSeleccionados[$mat->id])){
                $this->materialesSeleccionados[$mat->id]['cantidad_maxima'] = (int) $mat->cantidad_disponible;
                $this->materialesSeleccionados[$mat->id]['cantidad'] = min($this->materialesSeleccionados[$mat->id]['cantidad'],max(1, (int) $mat->cantidad_disponible));
                if ((int) $mat->cantidad_disponible === 0){
                    unset($this->materialesSeleccionados[$mat->id]);
                }
            }
        }

        return view('livewire.generar-solicitudes-prestamos', [
            'materiales' => $materiales
        ]);
    }

    public function agregarMaterial(int|string $id, string $nombre, string $tipoPrestamo, string $tipoDevolucion, int $cantidadDisponible)
    {
        if ($cantidadDisponible <= 0){
            return;
        }

        if (!isset($this->materialesSeleccionados[$id])){
            $this->materialesSeleccionados[$id] = [
                'id' => $id,
                'nombre' => $nombre,
                'tipo' => $tipoPrestamo,
                'tipo_devolucion' => $tipoDevolucion,
                'cantidad' => 1,
                'cantidad_maxima' => $cantidadDisponible,
            ];
        }else{
            if ($this->materialesSeleccionados[$id]['cantidad'] < $cantidadDisponible && $this->materialesSeleccionados[$id]['tipo'] == 'prestamos por cantidad'){
                $this->materialesSeleccionados[$id]['cantidad']++;
            }
            $this->materialesSeleccionados[$id]['cantidad_maxima'] = $cantidadDisponible;
        }

        $this->carritoAbierto = true;
    }

    public function cambiarCantidad(int|string $id, string $operacion)
    {
        if (!isset($this->materialesSeleccionados[$id])){
            return;
        }

        $actual = $this->materialesSeleccionados[$id]['cantidad'];
        $maxima = $this->materialesSeleccionados[$id]['cantidad_maxima'];

        if ($operacion === 'sum' && $actual < $maxima){
            $this->materialesSeleccionados[$id]['cantidad']++;
        }elseif ($operacion === 'res' && $actual > 1){
            $this->materialesSeleccionados[$id]['cantidad']--;
        }
    }

    public function eliminarMaterial(int|string $id)
    {
        unset($this->materialesSeleccionados[$id]);
    }

    public function enviarSolicitud(): void
    {
        if (empty($this->materialesSeleccionados)){
            session()->flash('error', 'No puedes realizar una solicitud vacía.');
            return;
        }

        $this->refrescarContadores();

        if ($this->limiteSolicitudes !== -1 && ($this->cantidadSolicitudes + 1) > $this->limiteSolicitudes){
            session()->flash('error', 'Alcanzaste el límite de solicitudes permitidas por usuario en este laboratorio.');
            return;
        }

        $infoUsuario = [
            'id' => session('id_usuario'),
            'nombre' => session('nombre'),
            'email' => session('email'),
            'id_grupo' => session('id_grupo'),
            'nombreGrupo' => $this->grupo->nombre,
            'idLaboratorio' => (string) $this->idLaboratorio,
            'nombreLaboratorio' => $this->laboratorio->nombre,
        ];

        $infoMaterial = array_values(array_map(function ($m){
            return [
                'id' => $m['id'],
                'nombre' => $m['nombre'],
                'cantidad' => $m['cantidad'],
                'tipo_devolucion' => $m['tipo_devolucion']
            ];
        }, $this->materialesSeleccionados));

        try{
            DB::transaction(function () use ($infoUsuario, $infoMaterial){
                foreach ($infoMaterial as $material) {
                    $inventario = Inventario::where('id', $material['id'])->where('id_laboratorio', $this->idLaboratorio)->lockForUpdate()->first();

                    if (!$inventario || $material['cantidad'] > $inventario->cantidad_disponible){
                        $disponible = $inventario?->cantidad_disponible ?? 0;
                        throw new \RuntimeException(
                            "Stock insuficiente para: {$material['nombre']}. Disponible: {$disponible}"
                        );
                    }
                }

                foreach ($infoMaterial as $material){
                    $inventario = Inventario::where('id', $material['id'])->where('id_laboratorio', $this->idLaboratorio)->lockForUpdate()->first();

                    $inventario->cantidad_disponible -= $material['cantidad'];

                    if ($material['tipo_devolucion'] == 'consumible') $inventario->cantidad_total -= $material['cantidad'];
                    
                    $inventario->save();
                }

                Solicitud::create([
                    'info_usuario' => $infoUsuario,
                    'info_material' => $infoMaterial,
                    'fecha' => now()->toDateTimeString(),
                ]);
            });
        }catch (\RuntimeException $e){
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->materialesSeleccionados = [];
        $this->buscador = '';
        $this->carritoAbierto = false;
        $this->refrescarContadores();

        session()->flash('success','¡Solicitud guardada con éxito!');
    }
}
