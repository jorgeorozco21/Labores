<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class DarDeBajaEquiposComputo extends Component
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
            ->whereIn('l.tipo',['computo','mixto'])
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->get()
        ;
    }

    public function render()
    {
        $bajas = 
            DB::table('bajas_equipos_computo as b')
            ->join('solicitudes_computo as sc','sc.id','=','b.id_reporte')
            ->join('computadoras as c','c.id','=','sc.id_computadora')
            ->join('laboratorios as l','l.id','=','c.id_laboratorio')
            ->select(
                'b.id',
                'b.id_reporte',
                'c.numero_computadora',
                'l.nombre',
                'b.descripcion',
                'b.created_at as fecha'
            )
            ->where('c.estado','=','activo')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereRaw('(SELECT estado FROM auditoria_computo 
                    WHERE id_solicitud = sc.id 
                    ORDER BY id DESC LIMIT 1) NOT IN (?, ?, ?)', ['reparado', 'baja autorizada', 'baja rechazada'])
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->where('c.id_laboratorio','=',(int)$this->filtro))
            ->when($this->buscador != '',fn ($query) => $query->where(function ($q){
                    $q->whereRaw('CAST(c.numero_computadora AS TEXT) ILIKE ?', ['%'.$this->buscador.'%']);
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->get()
        ;

        return view('livewire.dar-de-baja-equipos-computo', [
            'bajas' => $bajas
        ]);
    }

    public function abrirModalDescripcion(int $bajaId)
    {
        $baja = 
            DB::table('bajas_equipos_computo')
            ->select(
                'id', 
                'descripcion'
            )
            ->where('id','=',$bajaId)
            ->first()
        ;

        $this->solicitudDescripcionId = $baja->id;
        $this->descripcionModal = (string)$baja->descripcion;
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
        $actualizado = false;

        DB::transaction(function () use ($reporteId, $estado, &$actualizado){
            if ($estado == 'baja autorizada'){
                $reporte = DB::table('solicitudes_computo as sc')->where('sc.id','=',$reporteId)->lockForUpdate()->first();

                DB::table('computadoras as c')
                ->where('c.id','=',$reporte->id_computadora)
                ->update([
                    'estado' => 'inactivo',
                    'updated_at' => now()
                ]);

                DB::table('historial_bajas_equipos_computo')->insert([
                    'id_computadora' => $reporte->id_computadora,
                    'descripcion' => $reporte->descripcion,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
            
            DB::table('bajas_equipos_computo')->where('id_reporte','=',$reporteId)->delete();

            DB::table('auditoria_computo')->insert([
                'id_solicitud' => $reporteId,
                'estado' => $estado,
                'info_usuario' => json_encode([
                    'id' => session('id_usuario'),
                    'nombre' => session('nombre'),
                    'email' => session('email'),
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $actualizado = true;
        });

        if (!$actualizado) {
            session()->flash('success', "Error al actualizar la informacion.");
            return;
        }

        session()->flash('success', "Informacion actualizada correctamente.");
    }
}
