<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

use App\Livewire\Traits\HasBorradoMasivo;
use App\Models\AccesoOperaciones;

class CrudAccesos extends Component
{
    use HasBorradoMasivo;

    // Globales
    public $admin;
    public $buscador = '';
    public $gruposUsuarioIds = [];
    public $gruposPermitidosIds = [];
    public $gruposDescendientesIds = [];

    // Modal formulario
    public $modalFormulario = false;
    public $esEditar = false;

    // Campos formulario
    public $idAcceso;
    public $nombre;
    public $descripcion = '';

    // Control de accesos dinámicos y restricciones de visualización
    public $esAdmin = false;
    public $misAccesos = [];

    // Modal accesos
    public $accesosActuales = [];
    public $modalAccesos = false;

    public $estructuraPermisos = [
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

    public $accesosAsignados = [];

    public function mount()
    {
        $this->esAdmin = (bool) session("admin");
        $this->accesosAsignados = $this->estructuraVacia();
        $grupoActivo = session('id_grupo');

        if (!$this->esAdmin){
            $this->gruposPermitidosIds = $this->obtenerGruposDescendientes($grupoActivo);

            $this->estructuraPermisos = $this->construirEstructuraPermisosAsignados();
        }else{
            $this->gruposPermitidosIds = [];
        }

        $this->misAccesos = $this->obtenerPermisosDeGrupos([$grupoActivo]);
    }

    private function construirEstructuraPermisosAsignados(): array
    {
        $accesos = session('accesos');

        if (!is_array($accesos)){
            return [];
        }

        $resultado = [];

        foreach ($accesos as $item){
            $modulo = $item['modulo'] ?? null;
            $permisos = $item['permisos'] ?? [];

            if (!$modulo || !is_array($permisos)){
                continue;
            }

            $permisosLimpios = array_values(array_unique(array_filter($permisos)));

            if (empty($permisosLimpios)){
                continue;
            }

            $resultado[$modulo] = array_values(array_unique(array_merge(
                $resultado[$modulo] ?? [],
                $permisosLimpios
            )));
        }

        return $resultado;
    }

    public function render()
    {
        $query = 
            DB::table('accesos_operaciones as a')
            ->select(
                'a.id',
                'a.nombre',
                'a.descripcion'
            )
            ->where(
                'a.id_institucion',
                session('id_institucion')
            )
            ->when($this->buscador !== '', function ($q) {
                $q->where('a.nombre', 'ilike', '%' . $this->buscador . '%');
            })
        ;

        if (!$this->esAdmin){
            $query->whereIn(
                'a.id_grupo_creador',
                $this->gruposPermitidosIds
            );
        }

        $accesos = $query->orderBy('a.nombre', 'asc')->paginate(40)->withQueryString();

        return view('livewire.crud-accesos', [
            'accesos' => $accesos
        ]);
    }

    protected function rules()
    {
        return [
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string|max:255',
            'accesosAsignados' => [
                'required',
                function ($attribute, $value, $fail){
                    $tienePermiso = false;

                    $revisarPermisos = function ($array) use (&$revisarPermisos, &$tienePermiso){
                        foreach ($array as $item){
                            if (is_array($item)){
                                $revisarPermisos($item);
                            }elseif ($item === true){
                                $tienePermiso = true;
                            }
                        }
                    };

                    $revisarPermisos($value);

                    if (!$tienePermiso){
                        $fail('Debes seleccionar al menos un permiso.');
                    }
                },
            ]
        ];
    }

    protected function messages()
    {
        return [
            "nombre.required" => "El nombre del grupo de accesos es obligatorio.",
            "nombre.string" => "El nombre debe ser un texto válido.",
            "nombre.max" => "El nombre no puede exceder los 255 caracteres.",
            "descripcion.required" => "La descripcion es obligatoria",
            "descripcion.max" => "La descripcion no puede exceder los 2255 caracteres",
            "accesosAsignados.required" => "Debes seleccionar al menos un permiso."
        ];
    }

    public function crear()
    {
        $this->esEditar = false;
        $this->limpiarCampos();
        $this->modalFormulario = true;
    }

    public function editar($id)
    {
        $this->esEditar = true;
        $this->limpiarCampos();
        $this->idAcceso = $id;

        $registro = 
            DB::table('accesos_operaciones')
            ->where('id', '=', $id)
            ->first()
        ;

        if (!$registro){
            session()->flash('error', 'El acceso no existe.');
            return;
        }

        $this->nombre = $registro->nombre;
        $this->descripcion = $registro->descripcion ?? '';

        $permisosAsignados = 
            DB::table('accesos_permisos as ap')
            ->join('permisos as p','p.id','=','ap.id_permiso')
            ->select(
                'p.modulo',
                'p.permiso'
            )
            ->where('ap.id_acceso', '=', $id)
            ->get()
        ;

        $estado = $this->estructuraVacia();

        foreach ($permisosAsignados as $item){
            $this->marcarPermisoEnEstructura($estado, $item->modulo, $item->permiso, true);
        }

        $this->accesosAsignados = $estado;
        $this->modalFormulario = true;
    }

    public function guardar()
    {
        $this->validate();

        DB::transaction(function (){
            $idGrupo = session('id_grupo');

            if ($this->esEditar && $this->idAcceso){
                DB::table('accesos_operaciones')
                ->where('id','=',$this->idAcceso)
                ->update([
                    'nombre' => $this->nombre,
                    'descripcion' => $this->descripcion,
                    'id_grupo_creador' => $idGrupo,
                    'id_institucion' => session('id_institucion')
                ]);
                $accesoId = $this->idAcceso;
            }else{
                $accesoId = 
                    DB::table('accesos_operaciones')->insertGetId([
                        'nombre' => $this->nombre,
                        'descripcion' => $this->descripcion,
                        'id_grupo_creador' => $idGrupo,
                        'id_institucion' => session('id_institucion'),
                        'created_at' => now(),
                        'updated_at' => now()
                    ])
                ;
            }

            $seleccionados = $this->extraerPermisosActivos($this->accesosAsignados);

            $permisosIds = [];
            foreach ($seleccionados as [$modulo, $permiso]){
                $idPermiso = 
                    DB::table('permisos')
                    ->where('modulo','=',$modulo)
                    ->where('permiso','=',$permiso)
                    ->value('id')
                ;

                if ($idPermiso){
                    $permisosIds[] = $idPermiso;
                }
            }

            DB::table('accesos_permisos')->where('id_acceso', '=', $accesoId)->delete();

            if (!empty($permisosIds)) {
                $filas = array_map(fn($idPermiso) => [
                    'id_acceso' => $accesoId,
                    'id_permiso' => $idPermiso,
                    'created_at' => now(),
                    'updated_at' => now()
                ], array_unique($permisosIds));

                DB::table('accesos_permisos')->insert($filas);
            }
        });

        session()->flash('success', !$this->esEditar ? 'Grupo de Accesos creado correctamente' : 'Grupo de Accesos actualizado correctamente');

        $this->cerrarModal();
    }

    public function limpiarCampos()
    {
        $this->idAcceso = null;
        $this->nombre = '';
        $this->descripcion = '';
        $this->accesosAsignados = $this->estructuraVacia();
    }

    public function cerrarModal()
    {
        $this->modalFormulario = false;
        $this->limpiarCampos();
    }

    public function eliminar($id)
    {
        AccesoOperaciones::where('id',$id)->delete();

        session()->flash('success', 'Grupo de Accesos eliminado correctamente.');
    }

    private function estructuraVacia(): array
    {
        $construir = function ($nodo) use (&$construir){
            if (array_is_list($nodo)){
                $resultado = [];
                foreach ($nodo as $permiso){
                    $resultado[$permiso] = false;
                }
                return $resultado;
            }

            $resultado = [];
            foreach ($nodo as $clave => $subnodo){
                $resultado[$clave] = $construir($subnodo);
            }
            return $resultado;
        };

        return $construir($this->estructuraPermisos);
    }

    private function marcarPermisoEnEstructura(array &$array, string $modulo, string $permiso, bool $valor): void
    {
        if (isset($array[$modulo]) && is_array($array[$modulo])){
            if (array_key_exists($permiso, $array[$modulo]) && !is_array($array[$modulo][$permiso])){
                $array[$modulo][$permiso] = $valor;
                return;
            }
        }

        foreach ($array as &$sub){
            if (is_array($sub)){
                $this->marcarPermisoEnEstructura($sub, $modulo, $permiso, $valor);
            }
        }
    }

    private function extraerPermisosActivos(array $array, ?string $moduloActual = null): array
    {
        $activos = [];

        foreach ($array as $clave => $valor){
            if (is_array($valor)){
                $activos = array_merge($activos, $this->extraerPermisosActivos($valor, (string) $clave));
            }elseif ($valor === true && $moduloActual !== null){
                $activos[] = [$moduloActual, (string) $clave];
            }
        }

        return $activos;
    }
    
    private function obtenerGruposDescendientes(int $idGrupoRaiz): array
    {
        if (!$idGrupoRaiz) {
            return [];
        }

        $resultado = DB::select("
            WITH RECURSIVE rama AS (
                SELECT j.id, j.id_grupo
                FROM jerarquia j
                INNER JOIN grupos g ON g.id = j.id_grupo
                WHERE j.id_grupo = ?
                AND g.id_institucion = ?

                UNION

                SELECT hijo.id, hijo.id_grupo
                FROM jerarquia hijo
                INNER JOIN rama padre
                    ON hijo.id_jerarquia_padre = padre.id
                INNER JOIN grupos g
                    ON g.id = hijo.id_grupo
                WHERE g.id_institucion = ?
            )
            SELECT DISTINCT id_grupo
            FROM rama
        ", [
            $idGrupoRaiz,
            session('id_institucion'),
            session('id_institucion')
        ]);

        return array_map(
            fn($fila) => (int) $fila->id_grupo,
            $resultado
        );
    }

    private function obtenerPermisosDeGrupos(array $gruposIds): array
    {
        if (empty($gruposIds)){
            return [];
        }

        $accesosIds = 
            DB::table('grupo_accesos')
            ->whereIn('id_grupo', $gruposIds)
            ->pluck('id_acceso')
            ->unique()
            ->toArray()
        ;

        if (empty($accesosIds)){
            return [];
        }

        $filas = 
            DB::table('accesos_permisos as ap')
            ->join('permisos as p','p.id','=','ap.id_permiso')
            ->select(
                'p.modulo',
                'p.permiso'
            )
            ->whereIn('ap.id_acceso', $accesosIds)
            ->get()
        ;

        $resultado = [];
        foreach ($filas as $fila){
            $resultado[$fila->modulo][$fila->permiso] = true;
        }

        return $resultado;
    }

    // Extrae los accesos asignados a grupo de permisos
    public function mostrarAccesos($id)
    {
        $filas = 
            DB::table("accesos_permisos as ap")
            ->join("permisos as p","p.id","=","ap.id_permiso")
            ->select(
                "p.modulo",
                "p.permiso",
            )
            ->where("ap.id_acceso","=",$id)
            ->get()
        ;

        $agrupados = [];
        foreach ($filas as $fila){
            $agrupados[$fila->modulo][] = $fila->permiso;
        }

        $this->accesosActuales = $agrupados;

        $this->modalAccesos = true;
    }

    public function cerrarModalAccesos(){
        $this->accesosActuales = [];
        $this->modalAccesos = false;
    }

    // Borrado masivo
    public function seleccionarTodo()
    {
        $this->idsSeleccionados = 
            DB::table('accesos_operaciones as a')
            ->select(
                'a.id', 
                'a.nombre', 
                'a.descripcion'
            )
            ->when(session('id_institucion'), function ($q, $idInstitucion){
                $q->where('a.id_institucion','=',$idInstitucion);
            })
            ->when($this->buscador !== '', function ($q){
                $q->where('a.nombre','like','%'.$this->buscador.'%');
            })
            ->pluck('a.id')
            ->map(fn($id) => (string) $id) 
            ->toArray()
        ;
    }

    // Borrar elementos seleccionados
    public function borrarSeleccionados()
    {
        if (empty($this->idsSeleccionados)){
            return;
        }

        AccesoOperaciones::whereIn('id', $this->idsSeleccionados)->delete();

        $this->reset('idsSeleccionados', 'opcionesBorrado');

        session()->flash('success', 'Grupos de Accesos seleccionados eliminados correctamente.');
    }
}
