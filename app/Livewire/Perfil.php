<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Perfil extends Component
{
    // Globales
    public $usuario;
    public $grupos;
    public $historialesPendientes;
    public $historialesPasados;

    // Modal materiales
    public $mostrarModalMateriales = false;
    public ?int $idSolicitudMateriales = null;
    public array $materialesModal = [];

    // Formulario contraseña
    public $contrasenaActual = '';
    public $nuevaContrasena = '';
    public $validarContrasena = '';

    public function mount()
    {
        $this->usuario = 
            DB::table('usuarios as u')
            ->join('instituciones as i','i.id','=','u.id_institucion')
            ->select(
                'u.id',
                'u.nombre_usuario',
                'u.email',
                'u.nombre',
                'i.nombre as nombreInstitucion'
            )
            ->where('u.id','=',session('id_usuario'))
            ->first()
        ;

        $this->grupos = 
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g','g.id','=','gu.id_grupo')
            ->select(
                'g.nombre'
            )
            ->where('gu.id_usuario','=',session('id_usuario'))
            ->get()
        ;

        $this->historialesPasados = 
            DB::table('historial_usuarios as ha')
            ->join('laboratorios as l', function($join) {
                $join->on(
                    DB::raw("CAST(ha.info_usuario->>'idLaboratorio' AS INTEGER)"), 
                    '=', 
                    'l.id'
                );
            })
            ->select(
                'ha.id',
                'ha.info_material',
                'ha.descripcion',
                'ha.created_at'
            )
            ->where('ha.estado','=','recibido')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->orderBy('ha.id','asc')
            ->get()
        ;

        $this->historialesPendientes = 
            DB::table('historial_usuarios as ha')
            ->join('laboratorios as l', function($join) {
                $join->on(
                    DB::raw("CAST(ha.info_usuario->>'idLaboratorio' AS INTEGER)"), 
                    '=', 
                    'l.id'
                );
            })
            ->select(
                'ha.id',
                'ha.info_material',
                'ha.descripcion',
                'ha.created_at',
                DB::raw("(
                    SELECT COUNT(*) 
                    FROM historial_usuarios ha_sub 
                    WHERE CAST(ha_sub.info_usuario->>'id' AS INTEGER) = CAST(ha.info_usuario->>'id' AS INTEGER)
                    AND ha_sub.estado = 'pendiente'
                    AND NOT EXISTS (
                        SELECT 1 
                        FROM historial_usuarios ha_sub_dup 
                        WHERE ha_sub_dup.id_solicitud = ha_sub.id_solicitud 
                        AND ha_sub_dup.id != ha_sub.id
                    )
                ) as total_usuario_pendientes")
            )
            ->where('ha.estado','=','pendiente')
            ->where('l.id_institucion','=',session('id_institucion'))
            ->whereNotExists(function ($query) {
                $query->from('historial_usuarios as ha_dup')
                    ->whereColumn('ha_dup.id_solicitud', 'ha.id_solicitud')
                    ->where('ha_dup.id', '!=', DB::raw('ha.id'));
            })
            ->orderBy('ha.id','asc')
            ->get()
        ;
    }

    public function render()
    {
        return view('livewire.perfil');
    }

    public function abrirModalMateriales(int $historialId)
    {
        $registro = DB::table('historial_usuarios')
            ->select('id','info_material')
            ->where('id','=',$historialId)
            ->first();

        $decodificado = is_string($registro->info_material) ? json_decode($registro->info_material, true) : (array) $registro->info_material;

        $this->idSolicitudMateriales = (int)$registro->id;
        $this->materialesModal = is_array($decodificado) ? $decodificado : [];
        $this->mostrarModalMateriales = true;
    }

    public function cerrarModalMateriales()
    {
        $this->mostrarModalMateriales = false;
        $this->idSolicitudMateriales = null;
        $this->materialesModal = [];
    }

    public function cambiarContrasena()
    {
        $this->validate([
            'contrasenaActual' => ['required', 'string'],
            'nuevaContrasena' => ['required', 'string', 'min:8'],
            'validarContrasena' => ['required', 'string', 'same:nuevaContrasena'],
        ], [
            'contrasenaActual.required' => 'Ingresa tu contraseña actual.',
            'nuevaContrasena.required' => 'Ingresa la nueva contraseña.',
            'nuevaContrasena.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'validarContrasena.required' => 'Confirma tu nueva contraseña.',
            'validarContrasena.same' => 'La confirmación no coincide con la nueva contraseña.',
        ]);

        $usuarioId = session('id_usuario');
        $actualizado = false;

        DB::transaction(function () use ($usuarioId, &$actualizado){
            $registro = DB::table('usuarios')->select('id','contrasena')->where('id','=',$usuarioId)->lockForUpdate()->first();

            if (!Hash::check($this->contrasenaActual, $registro->contrasena)){
                return;
            }

            DB::table('usuarios')
                ->where('id','=',$usuarioId)
                ->update([
                    'contrasena' => Hash::make($this->nuevaContrasena),
                    'updated_at' => now(),
                ]);

            $actualizado = true;
        });

        if (!$actualizado) {
            $this->addError('contrasenaActual', 'La contraseña actual no es correcta.');
            return;
        }

        $this->reset(['contrasenaActual', 'nuevaContrasena', 'validarContrasena']);
        session()->flash('success', 'Contraseña actualizada correctamente.');
    }
}
