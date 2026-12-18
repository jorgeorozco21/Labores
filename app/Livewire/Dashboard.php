<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class Dashboard extends Component
{
    public function render()
    {
        $computadoras = 
            DB::table('computadoras as c')
            ->join('laboratorios as l','l.id','=','c.id_laboratorio')
            ->select(
                'c.estado',
                DB::raw('COUNT(*) as cantidad')
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->groupBy('c.estado')
            ->get()
        ;

        $inventarios = 
            DB::table('inventarios as i')
            ->join('laboratorios as l','l.id','=','i.id_laboratorio')
            ->join('materiales as m','m.id','=','i.id_material')
            ->select(
                'm.nombre',
                'i.cantidad_disponible',
                'i.cantidad_total',
                'l.nombre as nombreLaboratorio'
            )
            ->where('l.id_institucion','=',session('id_institucion'))
            ->where('i.cantidad_total','>',0)
            ->orderByRaw('(i.cantidad_disponible / i.cantidad_total) ASC')
            ->limit(5)
            ->get()
        ;

        $solicitudesMenos24 = 
            DB::table('solicitudes_computo as s')
            ->select(
                's.id'
            )
            ->where('s.created_at','>=',DB::raw("NOW() - INTERVAL '24 HOURS'"))
            ->whereRaw('(SELECT estado FROM auditoria_computo 
                    WHERE id_solicitud = s.id 
                    ORDER BY id DESC LIMIT 1) != ?', ['completado'])
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('auditoria_computo as a')
                    ->whereColumn('a.id_solicitud', 's.id');
            })
            ->get()
        ;

        $solicitudesMas24 = 
            DB::table('solicitudes_computo as s')
            ->select(
                's.id'
            )
            ->where('s.created_at','<',DB::raw("NOW() - INTERVAL '24 HOURS'"))
            ->whereRaw('(SELECT estado FROM auditoria_computo 
                    WHERE id_solicitud = s.id 
                    ORDER BY id DESC LIMIT 1) != ?', ['completado'])
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('auditoria_computo as a')
                    ->whereColumn('a.id_solicitud', 's.id');
            })
            ->get()
        ;

        return view('livewire.dashboard', [
            'computadoras' => $computadoras,
            'inventarios' => $inventarios,
            'solicitudesMenos24' => $solicitudesMenos24,
            'solicitudesMas24' => $solicitudesMas24
        ]);
    }
}
