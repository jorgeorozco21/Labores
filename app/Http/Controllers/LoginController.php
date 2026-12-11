<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function index()
    {
        if (session()->has('id_institucion')) {
            session()->forget(['id_usuario', 'id_institucion']);
        }

        return view('Login.index');
    }

    public function login(Request $request)
    {
        $usuario = 
            DB::table("usuarios as u")
            ->select(
                "u.id",
                "u.nombre_usuario",
                "u.contrasena",
                "u.nombre",
                "u.email",
                "u.id_institucion"
            )
            ->where("u.nombre_usuario","=",$request->nombre_usuario)
            ->first()
        ;

        if (!$usuario || !Hash::check($request->contrasena, $usuario->contrasena)) {
            return redirect()->route('login.index')->with("error", 'Usuario y/o Contraseña incorrecta')->withInput();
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
            return redirect()->route('login.index')->with("error", 'Servicios de institucion no activos')->withInput();
        }

        $historiales = 
            DB::table('historial_alumnos as ha')
            ->whereRaw("CAST(ha.info_usuario->>'id' AS INTEGER) = ?", [$usuario->id])
            ->where('ha.estado','=','pendiente')
            ->whereNotExists(function ($query) {
                $query->from('historial_alumnos as ha_dup')
                    ->whereColumn('ha_dup.id_solicitud', 'ha.id_solicitud')
                    ->where('ha_dup.id', '!=', DB::raw('ha.id'));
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
            session(["bloqueado" => true]);
        }else{
            session(["bloqueado" => false]);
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
            session(["admin" => true]);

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
                    'modulo'   => $modulo,
                    'span'     => $primero->span,
                    'url'      => $primero->url,
                    'path'     => $primero->path,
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

            session()->put('accesos', $accesos);

            return redirect('/admin');
        }else{
            return redirect('/seleccionar-tipo-usuario');
        }
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();      
        $request->session()->regenerateToken();

        return redirect()->route('login.index');
    }

    public function activarRol($rol)
    {

        if (!session("$rol")){
            return redirect('/seleccionar-tipo-usuario')->with('error', 'Acceso no autorizado.');
        }

        session(['tipo' => $rol]);

        return match ($rol){
            'normal' => redirect('/usuario/normal/laboratorios'),
            'encargado' => redirect('/usuario/encargado/solicitudes-pendientes'),
            'mantenimiento' => redirect('/usuario/mantenimiento/reportes-computo')
        };
    }
}
