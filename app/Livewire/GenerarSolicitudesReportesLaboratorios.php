<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class GenerarSolicitudesReportesLaboratorios extends Component
{
    // Globales
    public $buscador = '';

    public function render()
    {
        $laboratorios = 
            DB::table('grupo_laboratorios as gl')
            ->join('laboratorios as l','l.id','=','gl.id_laboratorio')
            ->select(
                'l.id',
                'l.nombre',
                'l.tipo',
                'l.slug'
            )
            ->where('gl.id_grupo','=',session('id_grupo'))
            ->when($this->buscador, function($query) {
                $query->where(function($q) {
                    $q->where('l.nombre','ilike','%'.$this->buscador.'%');
                });
            })
            ->orderBy('l.tipo', 'asc')
            ->orderBy('l.nombre', 'asc')
            ->get();
        ;

        return view('livewire.generar-solicitudes-reportes-laboratorios', [
            'laboratorios' => $laboratorios
        ]);
    }
}
