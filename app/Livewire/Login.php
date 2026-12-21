<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Login extends Component
{
    // Formulario 
    public $nombreUsuario = '';
    public $contrasena = '';

    public function render()
    {
        return view('livewire.login');
    }

    public function login()
    {
        $this->validate([
            'nombreUsuario' => ['required', 'string'],
            'contrasena' => ['required', 'string'],
        ], [
            'nombreUsuario.required' => 'Ingresa tu nombre de usuario.',
            'contrasena.required' => 'Ingresa tu contraseña.',
        ]);

        $usuario = DB::table('usuarios') ->where('nombre_usuario', '=', trim($this->nombreUsuario))->first();

        if (!$usuario || !Hash::check($this->contrasena, $usuario->contrasena)){
            $this->reset('contrasena');
            $this->addError('nombreUsuario', 'Usuario y/o Contraseña incorrecta.');
            return;
        }

        if ($usuario->nombre_usuario == "labores" && $usuario->email == "hola.labores.web@gmail.com" && $usuario->id_institucion == null){
            session(["tipo" => "labores"]);
            session (["id_usuario" => $usuario->id]);
            return redirect('/labores/instituciones');
        }

        $institucion = 
            DB::table("instituciones as i")
            ->join('servicios as s','s.id','=','i.id_servicio')
            ->select(
                's.gestor_laboratorio'
            )
            ->where('i.id','=',$usuario->id_institucion)
            ->first()
        ;

        if ($institucion->gestor_laboratorio == '0'){
            $this->reset('contrasena');
            $this->addError('error', 'Servicios de institución no activos.');
            return;
        }

        $historiales = 
            DB::table('historial_usuarios as ha')
            ->whereRaw("CAST(ha.info_usuario->>'id' AS INTEGER) = ?", [$usuario->id])
            ->where('ha.estado','=','pendiente')
            ->whereNotExists(function ($query) {
                $query->from('historial_usuarios as ha_dup')
                    ->whereColumn('ha_dup.id_solicitud', 'ha.id_solicitud')
                    ->where('ha_dup.id','!=',DB::raw('ha.id'));
            })
            ->count()
        ;

        $bloqueo =  
            DB::table('configuracion_avanzada as ca')
            ->select(
                'ca.limite_bloqueo'
            )
            ->where('ca.id_institucion','=',$usuario->id_institucion)
            ->first()
        ;

        if ($historiales >= $bloqueo->limite_bloqueo && $bloqueo->limite_bloqueo != -1){
            $this->reset('contrasena');
            $this->addError('error', 'Tu cuenta ha sido bloqueada.');
            return;
        }

        session([
            "id_usuario" => $usuario->id,
            "nombre_usuario" => $usuario->nombre_usuario,
            "nombre" => $usuario->nombre,
            "email" => $usuario->email,
            "id_institucion" => $usuario->id_institucion
        ]);

        $grupos =
            DB::table("grupo_usuarios as gu")
            ->join("grupos as g","g.id","=","gu.id_grupo")
            ->select(
                "g.id",
                "g.nombre",
                "g.id_institucion"   
            )
            ->where("gu.id_usuario","=",$usuario->id)
            ->get()
        ;

        $grupoAdmin = $grupos->first(function ($grupo){
            return $grupo->nombre === 'Admin' && is_null($grupo->id_institucion);
        });

        if (!is_null($grupoAdmin)){
            session()->forget('accesos');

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
                ->where('ga.id_grupo','=',$grupoAdmin->id)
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

            session([
                'admin' => true,
                'id_grupo' => $grupoAdmin->id,
                'accesos' => $accesos,
            ]);

            return redirect('/admin');
        }

        session()->forget('admin');

        return redirect('/seleccionar-tipo-usuario');
    }
}
