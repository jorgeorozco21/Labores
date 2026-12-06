<?php

namespace Database\Seeders;

use App\Models\AccesoOperaciones;
use App\Models\AccesoPermiso;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use App\Models\Institucion;
use App\Models\Usuario;
use App\Models\ConfiguracionAvanzada;
use App\Models\Grupo;
use App\Models\GrupoAccesos;
use App\Models\GrupoUsuario;
use App\Models\Jerarquia;
use App\Models\Permisos;
use App\Models\Servicios;
use Illuminate\Support\Facades\Hash;

class InfoBaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (){
            $grupoAdmin = Grupo::create([
                'nombre' => 'Admin',
                'id_institucion' => null,
            ]);

            Jerarquia::create([
                'id_grupo' => $grupoAdmin->id,
                'id_jerarquia_padre' => null,
            ]);

            $mapaPermisos = [
                "grupos" => ["crear", "borrar", "editar", "exportar"],
                "usuarios" => ["crear", "borrar", "editar", "cambiar_contrasena", "exportar_informacion"],
                "inventario" => ["exportar"],
                "materiales" => ["crear", "borrar", "editar", "exportar"],
                "laboratorios" => ["crear", "borrar", "editar", "exportar"],
                "accesos" => ["crear", "borrar", "editar"],
                "prestamos" => ["generar_solicitudes"],
                "reportes_computo" => ["generar_reportes"],
                "solicitudes_pendientes_prestamos" => ["gestionar"],
                "solicitudes_aceptadas_prestamos" => ["gestionar"],
                "reportes_pendientes_computo" => ["gestionar"],
                "reportes_aceptados_computo" => ["gestionar"],
                "mantenimiento_equipos_computo" => ["gestionar"],
                "mantenimiento_materiales" => ["gestionar"],
                "dar_de_baja_equipos_de_computo" => ["gestionar"],
                "dar_de_baja_materiales" => ["gestionar"],
                "analisis_de_datos" => ["exportar"],
                "historiales_alumnos" => ["modificar"],
                "informes_de_laboratorios_de_computo" => ["exportar", "modificar_plantilla", "asignar_informacion_a_equipos"],
                "informes_de_laboratorios_de_prestamos" => ["exportar", "agregar"],
            ];

            $permisoIds = [];
            foreach ($mapaPermisos as $modulo => $acciones){
                foreach ($acciones as $accion){
                    $permiso = Permisos::firstOrCreate([
                        'modulo' => $modulo,
                        'permiso' => $accion,
                    ]);
                    $permisoIds[] = $permiso->id;
                }
            }

            $accesoAdmin = AccesoOperaciones::create([
                'nombre' => 'Admin',
                'descripcion' => 'Permisos base globales para administradores de institución',
                'id_institucion' => null,
            ]);

            foreach ($permisoIds as $permisoId) {
                    AccesoPermiso::firstOrCreate([
                    'id_acceso'  => $accesoAdmin->id,
                    'id_permiso' => $permisoId,
                ]);
            }

            GrupoAccesos::firstOrCreate([
                'id_grupo'   => $grupoAdmin->id,
                'id_acceso' => $accesoAdmin->id,
            ]);


            $servicios = Servicios::create([
                'gestor_laboratorio' => "1",
            ]);

            $institucion = Institucion::create([
                'nombre' => 'Escuela',
                'clave'  => '1234',
                'tag'    => 'escuela',
                'id_servicio' => $servicios->id
            ]);

            ConfiguracionAvanzada::create([
                'id_institucion' => $institucion->id,
                'limite_solicitudes_prestamos' => -1,
                'limite_solicitudes_computo' => -1,
                'limite_bloqueo' => -1,
            ]);

            $usuarioEscuela = Usuario::create([
                'nombre_usuario' => 'escuela',
                'nombre' => 'Jonathan Orozco',
                'email' => 'prueba@g.c',
                'contrasena' => Hash::make('hola'),
                'id_institucion' => $institucion->id,
            ]);

            GrupoUsuario::firstOrCreate([
                'id_grupo' => $grupoAdmin->id,
                'id_usuario' => $usuarioEscuela->id,
            ]);

            Usuario::create([
                'nombre_usuario' => 'labores',
                'nombre' => 'Labores Web',
                'email' => 'hola.labores.web@gmail.com',
                'contrasena' => Hash::make('hola'),
                'id_institucion' => null,
            ]);
        });
    }
}
