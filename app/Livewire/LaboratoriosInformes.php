<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class LaboratoriosInformes extends Component
{
    // Globales
    public $buscador = '';
    public $filtro = 'Sin Filtro';
    public $laboratoriosPermitidos;

    public function mount()
    {
        $this->laboratoriosPermitidos = 
            DB::table('grupo_laboratorios as gl')
            ->where('gl.id_grupo','=',session('id_grupo'))
            ->pluck('gl.id_laboratorio')
            ->toArray()
        ;
    }

    // Mandamos informacion que necesita la vista inicialmente y incluye el funcionamiento de los buscadores
    public function render()
    {
        $query = 
            DB::table('laboratorios as l')
            ->select(
                'l.id',
                'l.nombre',
                'l.tipo',
                'l.slug'
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->when($this->buscador, function($query) {
                $query->where(function($q) {
                    $q->where('l.nombre','ilike','%'.$this->buscador.'%');
                });
            })
            ->when($this->filtro && $this->filtro !== 'Sin Filtro', function($query) {
                $query->where('l.tipo','=',$this->filtro);
            })
        ;

        if (session('admin') != true){
            $query->whereIn('l.id' ,$this->laboratoriosPermitidos);
        }

        $laboratorios = $query->orderBy('l.tipo','asc')->orderBy('l.nombre','asc')->get();

        return view('livewire.laboratorios-informes', [
            'laboratorios' => $laboratorios
        ]);
    }
}
