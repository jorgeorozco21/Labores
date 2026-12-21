<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class DarDeBajaMateriales extends Component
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
        $bajas = 
            DB::table('bajas_materiales as b')
            ->join('reportes_materiales as rm','rm.id','=','b.id_reporte')
            ->join('inventarios as i','i.id','=','rm.id_inventario')
            ->join('materiales as m','m.id','=','i.id_material')
            ->join('laboratorios as l','l.id','=','i.id_laboratorio')
            ->select(
                'b.id',
                'b.id_reporte',
                'm.nombre as nombreMaterial',
                'l.nombre as nombreLaboratorio',
                'b.descripcion',
                'b.cantidad',
                'b.created_at as fecha'
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->where(function ($query){
                $query->whereRaw('(SELECT estado FROM auditoria_reportes_materiales
                    WHERE id_reporte = rm.id
                    ORDER BY id DESC LIMIT 1) NOT IN (?, ?, ?)', ['reparado', 'recibido', 'baja autorizada'])
                    ->orWhereRaw('(SELECT estado FROM auditoria_reportes_materiales
                    WHERE id_reporte = rm.id
                    ORDER BY id DESC LIMIT 1) IS NULL');
            })
            ->when($this->filtro !== 'Sin Filtro' && $this->filtro !== '', fn ($query) => $query->where('i.id_laboratorio','=',(int)$this->filtro))
            ->when($this->buscador != '',fn ($query) => $query->where(function ($q){
                    $q->whereRaw('m.nombre ILIKE ?', ['%'.$this->buscador.'%']);
                })
            )
            ->whereIn('l.id',$this->laboratoriosPermitidos)
            ->get()
        ;

        return view('livewire.dar-de-baja-materiales', [
            'bajas' => $bajas
        ]);
    }

    public function abrirModalDescripcion(int $bajaId)
    {
        $baja = 
            DB::table('bajas_materiales')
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
                $reporte = DB::table('reportes_materiales')->where('id','=',$reporteId)->lockForUpdate()->first();
                $baja = DB::table('bajas_materiales')->where('id_reporte','=',$reporteId)->lockForUpdate()->first();

                $cantidadBaja = (int) $baja->cantidad;
                $restanteReporte = (int) $reporte->cantidad - $cantidadBaja;

                DB::table('inventarios as i')
                ->where('i.id','=',$reporte->id_inventario)
                ->update([
                    'cantidad_total' => DB::raw("GREATEST(0, cantidad_total - {$cantidadBaja})"),
                    'updated_at' => now()
                ]);

                if ($restanteReporte <= 0){
                    DB::table('reportes_materiales')->where('id','=',$reporteId)->delete();
                }else{
                    DB::table('reportes_materiales')
                    ->where('id','=',$reporteId)
                    ->update([
                        'cantidad' => $restanteReporte,
                        'updated_at' => now()
                    ]);

                    DB::table('auditoria_reportes_materiales')->insert([
                        'id_reporte' => $reporteId,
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
                }

                DB::table('historial_bajas_materiales')->insert([
                    'id_inventario' => $reporte->id_inventario,
                    'descripcion' => $reporte->descripcion,
                    'cantidad' => $reporte->cantidad,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
                
            DB::table('bajas_materiales')->where('id_reporte','=',$reporteId)->delete();

            $actualizado = true;
        });

        if (!$actualizado) {
            session()->flash('success', "Error al actualizar la informacion.");
            return;
        }

        session()->flash('success', "Informacion actualizada correctamente.");
    }
}
