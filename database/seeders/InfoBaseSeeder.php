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

            $metaModulos = [
                'dashboard' => [
                    'span' => 'Dashboard',
                    'url'  => '/admin',
                    'path' => 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10',
                    'orden' => 11
                ],
                'configuracion_avanzada' => [
                    'span' => 'Configuración Avanzada',
                    'url'  => '/admin/configuracion-avanzada',
                    'path' => 'M12 15a3 3 0 100-6 3 3 0 000 6z M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z',
                    'orden' => 21
                ],
                'grupos' => [
                    'span' => 'Grupos',
                    'url'  => '/admin/grupos',
                    'path' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
                    'orden' => 14
                ],
                'usuarios' => [
                    'span' => 'Usuarios',
                    'url'  => '/admin/usuarios',
                    'path' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
                    'orden' => 12
                ],
                'inventario' => [
                    'span' => 'Inventario',
                    'url'  => '/admin/inventario',
                    'path' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                    'orden' => 17
                ],
                'materiales' => [
                    'span' => 'Materiales',
                    'url'  => '/admin/materiales',
                    'path' => 'M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z',
                    'orden' => 16
                ],
                'laboratorios' => [
                    'span' => 'Laboratorios',
                    'url'  => '/admin/laboratorios',
                    'path' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1',
                    'orden' => 15
                ],
                'accesos' => [
                    'span' => 'Accesos',
                    'url'  => '/admin/accesos',
                    'path' => 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
                    'orden' => 13
                ],
                'prestamos_y_reportes_computo' => [
                    'span' => 'Generar Solicitudes y Reportes',
                    'url'  => '/usuario/laboratorios',
                    'path' => 'M16 9V5a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h3M8 7h5M8 11h3m4.5 0a4.5 4.5 0 100 9 4.5 4.5 0 000-9zm3.3 7.8L21 21m-5.5-7.5v2m0 2h.01',
                    'orden' => 1
                ],
                'solicitudes_pendientes_prestamos' => [
                    'span' => 'Solicitudes Pendientes de Préstamos',
                    'url'  => '/usuario/solicitudes-pendientes-prestamos',
                    'path' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'orden' => 2
                ],
                'solicitudes_aceptadas_prestamos' => [
                    'span' => 'Solicitudes Aceptadas de Préstamos',
                    'url'  => '/usuario/solicitudes-aceptadas',
                    'path' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                    'orden' => 3
                ],
                'reportes_pendientes_computo' => [
                    'span' => 'Reportes Pendientes de Cómputo',
                    'url'  => '/usuario/reportes-pendientes-computo',
                    'path' => 'M9 12h6m-6 4h6M9 8h6M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z',
                    'orden' => 4
                ],
                'reportes_aceptados_computo' => [
                    'span' => 'Reportes Aceptados de Cómputo',
                    'url'  => '/usuario/reportes-aceptados-computo',
                    'path' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                    'orden' => 5
                ],
                'reportes_materiales' => [
                    'span' => 'Reportes Materiales',
                    'url'  => '/usuario/reportes-aceptados-materiales',
                    'path' => 'M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z',
                    'orden' => 6
                ],
                'mantenimiento_equipos_computo' => [
                    'span' => 'Mantenimiento de Cómputo',
                    'url'  => '/usuario/reportes-computo',
                    'path' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                    'orden' => 7
                ],
                'mantenimiento_materiales' => [
                    'span' => 'Mantenimiento de Materiales',
                    'url'  => '/usuario/reportes-materiales',
                    'path' => 'M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z',
                    'orden' => 8
                ],
                'dar_de_baja_equipos_de_computo' => [
                    'span' => 'Baja de Equipos de Cómputo',
                    'url'  => '/usuario/dar-baja-equipos-computo',
                    'path' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                    'orden' => 9
                ],
                'dar_de_baja_materiales' => [
                    'span' => 'Baja de Materiales',
                    'url'  => '/usuario/dar-baja-materiales',
                    'path' => 'M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z',
                    'orden' => 10
                ],
                'analisis_de_datos' => [
                    'span' => 'Análisis de Datos',
                    'url'  => '/admin/analisis-datos',
                    'path' => 'M4 20h16M7 14v6m5-11v11m5-5v5',
                    'orden' => 20
                ],
                'historiales_usuarios' => [
                    'span' => 'Historiales de Usuarios',
                    'url'  => '/usuario/historial-usuarios',
                    'path' => 'M5 8h14M5 8a2 2 0 012-2h10a2 2 0 012 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4',
                    'orden' => 18
                ],
                'informes_de_laboratorios' => [
                    'span' => 'Informes de Laboratorios',
                    'url'  => '/admin/informes/laboratorios',
                    'path' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'orden' => 19
                ],
            ];

            $mapaPermisos = [
                'dashboard' => ['ver'],
                'configuracion_avanzada' => ['ver', 'editar'],
                'grupos' => ['ver', 'crear', 'borrar', 'editar', 'exportar'],
                'usuarios' => ['ver', 'crear', 'borrar', 'editar', 'cambiar_contrasena', 'exportar'],
                'inventario' => ['ver', 'exportar'],
                'materiales' => ['ver', 'crear', 'borrar', 'editar', 'exportar'],
                'laboratorios' => ['ver', 'crear', 'borrar', 'editar', 'exportar'],
                'accesos' => ['ver', 'crear', 'borrar', 'editar'],
                'prestamos_y_reportes_computo' => ['generar_solicitudes', 'generar_reportes'],
                'solicitudes_pendientes_prestamos' => ['gestionar'],
                'solicitudes_aceptadas_prestamos' => ['gestionar'],
                'reportes_pendientes_computo' => ['gestionar'],
                'reportes_aceptados_computo' => ['gestionar'],
                'reportes_materiales' => ['gestionar'],
                'mantenimiento_equipos_computo' => ['gestionar'],
                'mantenimiento_materiales' => ['gestionar'],
                'dar_de_baja_equipos_de_computo' => ['gestionar'],
                'dar_de_baja_materiales' => ['gestionar'],
                'analisis_de_datos' => ['ver', 'exportar'],
                'historiales_usuarios' => ['ver', 'modificar'],
                'informes_de_laboratorios' => ['ver', 'modificar_plantilla', 'asignar_informacion_a_equipos', 'agregar_equipo', 'habilitar_o_deshabilitar_equipo', 'reemplazar_equipo', 'exportar_informacion_equipos', 'agregar_inventario', 'editar_inventario', 'borrar_inventario', 'exportar_inventario', 'exportar_informacion_solicitudes', 'exportar_informacion_reportes']
            ];

            $modulosAdmin = [
                'dashboard',
                'usuarios',
                'grupos',
                'inventario',
                'materiales',
                'accesos',
                'laboratorios',
                'analisis_de_datos',
                'historiales_usuarios',
                'informes_de_laboratorios',
                'configuracion_avanzada'
            ];

            $permisoIds = [];
            $permisosAdminIds = [];

            foreach ($mapaPermisos as $modulo => $acciones){
                foreach ($acciones as $accion){
                    $permiso = Permisos::updateOrCreate(
                        [
                            'modulo' => $modulo,
                            'permiso' => $accion,
                        ],
                        [
                            'span' => $metaModulos[$modulo]['span'],
                            'url' => $metaModulos[$modulo]['url'],
                            'path' => $metaModulos[$modulo]['path'],
                            'orden' => $metaModulos[$modulo]['orden'] ?? 99,
                        ]
                    );

                    $permisoIds[] = $permiso->id;

                    if (in_array($modulo, $modulosAdmin, true)){
                        $permisosAdminIds[] = $permiso->id;
                    }
                }
            }

            $accesoAdmin = AccesoOperaciones::create([
                'nombre' => 'Admin',
                'descripcion' => 'Permisos base para administradores de institución',
                'id_grupo_creador' => null,
                'id_institucion' => null
            ]); 

            foreach ($permisosAdminIds as $permisoId){
                AccesoPermiso::firstOrCreate([
                    'id_acceso' => $accesoAdmin->id,
                    'id_permiso' => $permisoId,
                ]);
            }

            GrupoAccesos::firstOrCreate([
                'id_grupo' => $grupoAdmin->id,
                'id_acceso' => $accesoAdmin->id,
            ]);


            $servicios = Servicios::create([
                'gestor_laboratorio' => "1",
            ]);

            $institucion = Institucion::create([
                'nombre' => 'Escuela',
                'clave' => '1234',
                'tag' => 'escuela',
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
