<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class SeleccionarTipoUsuario extends Component
{
    // Globales
    public $grupos;

    public function mount()
    {
        $filas = 
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g','g.id','=','gu.id_grupo')
            ->leftJoin('grupo_accesos as ga','ga.id_grupo','=','g.id')
            ->leftJoin('accesos_operaciones as ap','ap.id','=','ga.id_acceso')
            ->select(
                'g.id',
                'g.nombre',
                'ap.nombre as nombre_acceso'
            )
            ->where('gu.id_usuario', session('id_usuario'))
            ->get()
        ;

        $this->grupos = 
            $filas
            ->groupBy('id')
            ->map(function ($items){
                $grupo = $items->first();

                return [
                    'id' => $grupo->id,
                    'nombre' => $grupo->nombre,
                    'accesos' => $items->pluck('nombre_acceso')
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray(),
                ];
            })
            ->values()
            ->toArray()
        ;
    }

    public function render()
    {
        return view('livewire.seleccionar-tipo-usuario');
    }

    public function activarRoles($id)
    {
        session()->forget(['id_grupo','accesos']);

        $filas = 
            DB::table('grupo_accesos as ga')
            ->join('accesos_permisos as ap','ap.id_acceso','=','ga.id_acceso')
            ->join('permisos as p','p.id','=','ap.id_permiso')
            ->select(
                'p.modulo',
                'p.permiso',
                'p.span',
                'p.url',
                'p.path'
            )
            ->where('ga.id_grupo','=',$id)
            ->orderBy('p.orden')
            ->get()
        ;

        $accesos = 
            $filas->groupBy('modulo')
            ->map(function ($items, $modulo) {
                $primero = $items->first();

                return [
                    'modulo' => $modulo,
                    'span' => $primero->span,
                    'url' => $primero->url,
                    'path' => $primero->path,
                    'permisos' => $items->pluck('permiso')
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray(),
                ];
            })
            ->values()
            ->toArray()
        ;

        session()->put('id_grupo', $id);
        session()->put('accesos', $accesos);

        return redirect($accesos[0]['url']);
    }
}
