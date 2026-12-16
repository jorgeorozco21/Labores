<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\FilasImport;
use Illuminate\Support\Facades\Validator;

use App\Livewire\Traits\HasBorradoMasivo;
use App\Models\Usuario;
use App\Services\BrevoService;
use App\Exports\ArchivoUsuariosExport;
use App\Exports\InformacionUsuariosExport;

class CrudUsuarios extends Component
{
    use WithPagination;
    use HasBorradoMasivo;
    use WithFileUploads;

    // Globales
    public $admin;
    public $gruposDisponibles;
    public $bloqueo;
    public $gruposUsuarioIds = [];
    public $gruposPermitidosIds = [];
    public $esAdmin = false;
    public $misAccesos = [];
    public $buscador = '';
    public $filtroGrupo = '';

    // Modal formulario
    public $modalFormulario = false;
    public $esEditar = false;

    // Modal grupos del usuario
    public $modalGrupos = false;
    public $gruposMostrar = [];

    // Campos formulario
    public $idUsuario;
    public $nombre_usuario = '';
    public $nombre = '';
    public $email = '';
    public $selectGrupo = '';
    public $gruposSeleccionados = [];

    // Modal Carga Masiva
    public $archivo;
    public $erroresExcel = [];
    public $modalCargaMasiva = false;

    // Modal Edicion Masiva
    public $selectGrupo1;
    public $selectGrupo2;
    public $modalEdicionMasiva = false;

    // Modal Historiales
    public $modalHistoriales = false;
    public $historialesPendientes = '';
    public $historialesRecibidos = '';

    // Modal Auditoria
    public $modalAuditoria = false;
    public $auditorias;

    public function mount()
    {
        $idUsuarioSesion = session('id_usuario');
        $idInstitucion = session('id_institucion');

        $this->admin =
            DB::table('usuarios as u')
            ->select(
                'u.id',
                'u.nombre_usuario',
                'u.email',
                'u.id_institucion'
            )
            ->where('u.id', '=', $idUsuarioSesion)
            ->first();

        $this->gruposUsuarioIds =
            DB::table('grupo_usuarios')
            ->where('id_usuario', '=', $idUsuarioSesion)
            ->pluck('id_grupo')
            ->toArray();

        $this->gruposPermitidosIds = $this->obtenerGruposDescendientes($this->gruposUsuarioIds);

        $this->esAdmin = (session("admin")) ? true : false;

        $this->misAccesos = $this->obtenerPermisosDeGrupos($this->gruposUsuarioIds);

        $queryGrupos =
            DB::table('grupos as g')
            ->select(
                'g.id',
                'g.nombre'
            )
            ->where('g.id_institucion', '=', $idInstitucion);

        if (!$this->esAdmin) {
            $queryGrupos->whereIn('g.id', $this->gruposPermitidosIds);
        }

        $this->gruposDisponibles = $queryGrupos->orderBy('g.nombre', 'asc')->get();

        $this->bloqueo =
            DB::table('configuracion_avanzada as ca')
            ->select('ca.limite_bloqueo')
            ->where('ca.id_institucion','=',$idInstitucion)
            ->first()
        ;
    }

    public function render()
    {
        $idInstitucion = session('id_institucion');

        // Excluir usuarios que pertenecen al grupo global Admin
        $adminsGlobalesIds =
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g','g.id','=','gu.id_grupo')
            ->where('g.nombre','=','Admin')
            ->whereNull('g.id_institucion')
            ->pluck('gu.id_usuario')
            ->toArray()
        ;

        $subPendientes = "(
            SELECT COUNT(*)
            FROM historial_usuarios ha
            WHERE CAST(ha.info_usuario->>'id' AS INTEGER) = u.id
            AND ha.estado = 'pendiente'
            AND NOT EXISTS (
                SELECT 1
                FROM historial_usuarios ha_dup
                WHERE ha_dup.id_solicitud = ha.id_solicitud
                AND ha_dup.id != ha.id
            )
        )";

        $query =
            DB::table('usuarios as u')
            ->leftJoin('grupo_usuarios as gu','gu.id_usuario','=','u.id')
            ->leftJoin('grupos as g','g.id','=','gu.id_grupo')
            ->select(
                'u.id',
                'u.nombre_usuario',
                'u.email',
                'u.nombre',
                DB::raw("{$subPendientes} as historiales_pendientes")
            )
            ->where('u.id_institucion','=',$idInstitucion)
            ->when(!empty($adminsGlobalesIds), function ($q) use ($adminsGlobalesIds){
                $q->whereNotIn('u.id',$adminsGlobalesIds);
            })
            ->when(!$this->esAdmin, function ($q){
                $q->whereIn('gu.id_grupo',$this->gruposPermitidosIds);
            })
            ->when($this->filtroGrupo !== '', function ($q){
                $q->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('grupo_usuarios as gu_f')
                        ->whereColumn('gu_f.id_usuario', 'u.id')
                        ->where('gu_f.id_grupo', '=', $this->filtroGrupo);
                });
            })
            ->when(trim($this->buscador) !== '', function ($q){
                $palabras = array_filter(explode(' ',trim($this->buscador)));

                $q->where(function ($sub) use ($palabras){
                    foreach ($palabras as $palabra){
                        $sub->where(function ($campo) use ($palabra){
                            $campo->orWhere('u.nombre_usuario','ilike','%'.$palabra.'%')
                                ->orWhere('u.nombre','ilike','%'.$palabra.'%')
                                ->orWhere('u.email','ilike','%'.$palabra.'%');
                        });
                    }
                });
            })
            ->groupBy('u.id','u.nombre_usuario','u.email','u.nombre')
            ->orderBy('u.nombre_usuario','asc');

        $usuarios = $query->paginate(40)->withQueryString();

        return view('livewire.crud-usuarios', [
            'usuarios' => $usuarios
        ]);
    }

    protected function rules()
    {
        $idInstitucion = session('id_institucion');
        $institucion = 
            DB::table('instituciones')
            ->select(
                'tag'
            )
            ->where('id','=',$idInstitucion)
            ->first()
        ;

        $tag = $institucion?->tag ?? '';

        return [
            'nombre_usuario' => [
                'required',
                'string',
                'max:255',
                $this->esEditar && $this->idUsuario
                    ? 'unique:usuarios,nombre_usuario,' . $this->idUsuario
                    : 'unique:usuarios,nombre_usuario',
                function ($attribute, $value, $fail) use ($tag) {
                    if ($tag !== '' && !str_starts_with($value, $tag)) {
                        $fail("El Nombre de Usuario debe iniciar con el prefijo '{$tag}'.");
                    }
                    if (str_contains($value, ' ')) {
                        $fail('El Nombre de Usuario no puede contener espacios.');
                    }
                },
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                $this->esEditar && $this->idUsuario
                    ? 'unique:usuarios,email,' . $this->idUsuario
                    : 'unique:usuarios,email',
            ],
            'nombre' => 'required|string|max:255',
            'gruposSeleccionados' => 'required|array|min:1',
        ];
    }

    protected function messages()
    {
        return [
            'nombre_usuario.required' => 'Nombre de Usuario es obligatorio.',
            'nombre_usuario.max' => 'Nombre de Usuario no debe exceder los 255 caracteres.',
            'nombre_usuario.unique' => 'Nombre de Usuario ya existente.',
            'email.required' => 'Correo Electrónico obligatorio.',
            'email.email' => 'Correo Electrónico inválido.',
            'email.max' => 'El correo electrónico no debe exceder los 255 caracteres.',
            'email.unique' => 'Correo Electrónico ya registrado.',
            'nombre.required' => 'El Nombre es obligatorio.',
            'nombre.max' => 'El Nombre no debe exceder los 255 caracteres.',
            'gruposSeleccionados.required' => 'Debes seleccionar al menos un grupo.',
            'gruposSeleccionados.min' => 'Debes seleccionar al menos un grupo.',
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

        $usuario = Usuario::findOrFail($id);

        $this->idUsuario = $usuario->id;
        $this->nombre_usuario = $usuario->nombre_usuario;
        $this->nombre = $usuario->nombre;
        $this->email = $usuario->email;

        $gruposUsuario =
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g', 'g.id', '=', 'gu.id_grupo')
            ->select('gu.id_grupo', 'g.nombre')
            ->where('gu.id_usuario', '=', $this->idUsuario)
            ->get();

        foreach ($gruposUsuario as $grupo){
            $this->gruposSeleccionados[] = [
                'id' => $grupo->id_grupo,
                'nombre' => $grupo->nombre,
            ];
        }

        $this->modalFormulario = true;
    }

    public function guardar(BrevoService $brevo)
    {
        $this->validate();

        $esNuevo = !$this->esEditar || empty($this->idUsuario);
        $contrasenaPlana = null;
        $usuarioGuardado = null;

        DB::transaction(function () use ($esNuevo, &$contrasenaPlana, &$usuarioGuardado){
            $idInstitucion = session('id_institucion');

            if ($esNuevo){
                $contrasenaPlana = Str::random(12);

                $usuarioGuardado = Usuario::create([
                    'nombre_usuario' => $this->nombre_usuario,
                    'nombre' => $this->nombre,
                    'email' => $this->email,
                    'contrasena' => Hash::make($contrasenaPlana),
                    'id_institucion' => $idInstitucion,
                ]);
            }else{
                $usuarioGuardado = Usuario::findOrFail($this->idUsuario);
                $usuarioGuardado->update([
                    'nombre_usuario' => $this->nombre_usuario,
                    'nombre' => $this->nombre,
                    'email' => $this->email,
                ]);
            }

            $idsGruposNuevos = array_unique(array_column($this->gruposSeleccionados, 'id'));

            DB::table('grupo_usuarios')->where('id_usuario', '=', $usuarioGuardado->id)->delete();

            if (!empty($idsGruposNuevos)){
                $filas = array_map(fn($idGrupo) => [
                    'id_usuario' => $usuarioGuardado->id,
                    'id_grupo' => $idGrupo,
                ], $idsGruposNuevos);

                DB::table('grupo_usuarios')->insert($filas);
            }
        });

        if ($esNuevo && $usuarioGuardado && $contrasenaPlana) {
            $html = view('emails.usuario_creado', [
                'usuario' => $usuarioGuardado->nombre_usuario,
                'contrasena' => $contrasenaPlana,
            ])->render();

            $brevo->send(
                $usuarioGuardado->email,
                'Tu cuenta Labores fue creada',
                $html,
                $usuarioGuardado->nombre_usuario
            );
        }

        session()->flash('success', $esNuevo ? 'Usuario creado correctamente' : 'Información editada correctamente');

        $this->cerrarModal();
    }

    public function agregarGrupo()
    {
        if ($this->selectGrupo == ''){
            return;
        }

        foreach ($this->gruposSeleccionados as $grupo){
            if ($grupo['id'] == $this->selectGrupo){
                return;
            }
        }

        $grupo = 
            DB::table('grupos as g')
            ->select(
                'g.id', 
                'g.nombre'
            )
            ->where('id','=',$this->selectGrupo)
            ->first()
        ;

        if ($grupo){
            $this->gruposSeleccionados[] = [
                'id' => $grupo->id,
                'nombre' => $grupo->nombre,
            ];
        }
    }

    public function eliminarGrupo($id)
    {
        foreach ($this->gruposSeleccionados as $indice => $grupo){
            if ($grupo['id'] == $id){
                unset($this->gruposSeleccionados[$indice]);
                break;
            }
        }

        $this->gruposSeleccionados = array_values($this->gruposSeleccionados);
    }

    public function mostrarGrupos($id)
    {
        $this->gruposMostrar =
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g','g.id','=','gu.id_grupo')
            ->select(
                'gu.id_grupo', 
                'g.nombre'
            )
            ->where('gu.id_usuario','=',$id)
            ->orderBy('g.nombre', 'asc')
            ->get()
        ;

        $this->modalGrupos = true;
    }

    public function cerrarModalGrupos()
    {
        $this->modalGrupos = false;
        $this->gruposMostrar = [];
    }

    public function cambiarContrasena($id, BrevoService $brevo)
    {
        $nuevaContrasena = Str::random(12);
        $usuario = Usuario::findOrFail($id);

        $usuario->update([
            'contrasena' => Hash::make($nuevaContrasena),
        ]);

        $html = view('emails.cambio_contrasena', [
            'usuario' => $usuario->nombre_usuario,
            'contrasena' => $nuevaContrasena,
        ])->render();

        $brevo->send(
            $usuario->email,
            'Tu contraseña ha sido actualizada',
            $html,
            $usuario->nombre_usuario
        );

        session()->flash('success', 'Contraseña actualizada correctamente.');
    }

    public function eliminar($id)
    {
        DB::transaction(function () use ($id){
            DB::table('grupo_usuarios')->where('id_usuario', '=', $id)->delete();
            Usuario::findOrFail($id)->delete();
        });

        session()->flash('success', 'Usuario borrado correctamente.');
    }

    public function seleccionarTodo()
    {
        $idInstitucion = session('id_institucion');

        $adminsGlobalesIds =
            DB::table('grupo_usuarios as gu')
            ->join('grupos as g','g.id','=','gu.id_grupo')
            ->where('g.nombre','=','Admin')
            ->whereNull('g.id_institucion')
            ->pluck('gu.id_usuario')
            ->toArray();

        $query =
            DB::table('usuarios as u')
            ->leftJoin('grupo_usuarios as gu', 'gu.id_usuario', '=', 'u.id')
            ->where('u.id_institucion','=',$idInstitucion)
            ->when(!empty($adminsGlobalesIds), function ($q) use ($adminsGlobalesIds){
                $q->whereNotIn('u.id',$adminsGlobalesIds);
            })
            ->when(!$this->esAdmin, function ($q){
                $q->whereIn('gu.id_grupo',$this->gruposPermitidosIds);
            })
            ->when($this->filtroGrupo !== '', function ($q){
                $q->where('gu.id_grupo','=',$this->filtroGrupo);
            })
            ->when(trim($this->buscador) !== '', function ($q){
                $palabras = array_filter(explode(' ', trim($this->buscador)));

                $q->where(function ($sub) use ($palabras){
                    foreach ($palabras as $palabra) {
                        $sub->where(function ($campo) use ($palabra){
                            $campo->orWhere('u.nombre_usuario','ilike','%'.$palabra.'%')
                                ->orWhere('u.nombre','ilike','%'.$palabra.'%')
                                ->orWhere('u.email','ilike','%'.$palabra.'%');
                        });
                    }
                });
            });

        $this->idsSeleccionados = $query
            ->distinct()
            ->pluck('u.id')
            ->map(fn($id) => (string) $id)
            ->toArray();
    }

    public function borrarSeleccionados()
    {
        if (empty($this->idsSeleccionados)){
            return;
        }

        DB::transaction(function (){
            DB::table('grupo_usuarios')->whereIn('id_usuario',$this->idsSeleccionados)->delete();
            Usuario::whereIn('id',$this->idsSeleccionados)->delete();
        });

        $this->reset('idsSeleccionados','opcionesBorrado');

        session()->flash('success', 'Usuarios seleccionados eliminados correctamente.');
    }

    public function archivoCarga()
    {
        return Excel::download(new ArchivoUsuariosExport, 'usuarios.xlsx');
    }

    public function exportarUsuarios()
    {
        return Excel::download(new InformacionUsuariosExport(session('id_institucion')), 'informacion_usuarios.xlsx');
    }

    public function limpiarCampos()
    {
        $this->idUsuario = null;
        $this->nombre_usuario = '';
        $this->nombre = '';
        $this->email = '';
        $this->selectGrupo = '';
        $this->gruposSeleccionados = [];
        $this->resetValidation();
    }

    public function cerrarModal()
    {
        $this->modalFormulario = false;
        $this->limpiarCampos();
    }

    public function mostrarHistorial($id)
    {
        $this->historialesPendientes = 
            DB::table('historial_usuarios as ha')
            ->whereRaw("CAST(ha.info_usuario->>'id' AS INTEGER) = ?",[$id])
            ->where('ha.estado','=','pendiente')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('historial_usuarios as ha_dup')
                    ->whereColumn('ha_dup.id_solicitud','ha.id_solicitud')
                    ->whereColumn('ha_dup.id','!=','ha.id');
            })
            ->get()
        ;

        $this->historialesRecibidos = 
            DB::table('historial_usuarios as ha_rec')
            ->whereRaw("CAST(ha_rec.info_usuario->>'id' AS INTEGER) = ?",[$id])
            ->where('ha_rec.estado','=','recibido')
            ->get()
        ;

        $this->modalHistoriales = true;
    }

    public function cerrarModalHistorial()
    {
        $this->historialesPendientes = [];
        $this->historialesRecibidos = [];
        $this->modalHistoriales = false;
    }

    public function mostrarAuditorias($id)
    {
        $this->auditorias = 
            DB::table("historial_usuarios as ha")
            ->select(
                'ha.info_auditoria',
                'ha.info_usuario',
                'ha.created_at',
                'ha.estado'
            )
            ->where("ha.id_solicitud","=",$id)
            ->get()
        ;

        $this->modalAuditoria = true;
    }

    public function cerrarModalAuditorias()
    {
        $this->auditorias = [];
        $this->modalAuditoria = false;
    }

    public function abrirModalEdicionMasiva()
    {
        $this->modalEdicionMasiva = true;
    }
    public function cerrarModalEdicionMasiva()
    {
        $this->selectGrupo1 = '';
        $this->selectGrupo2 = '';
        $this->modalEdicionMasiva = false;
    }

    public function edicionMasiva()
    {
        $this->validate([
            'selectGrupo1' => ['required','integer','different:selectGrupo2'],
            'selectGrupo2' => ['required','integer']
        ],[
            'selectGrupo1.required' => 'Selecciona el grupo de origen.',
            'selectGrupo2.required' => 'Selecciona el grupo de destino.',
            'selectGrupo1.different' => 'El grupo de origen y el de destino deben ser distintos.'
        ]);

        DB::transaction(function (){
            DB::table('grupo_usuarios')
                ->where('id_grupo', $this->selectGrupo1)
                ->whereExists(function ($query){
                    $query->select(DB::raw(1))
                        ->from('grupo_usuarios as gu_destino')
                        ->whereColumn('gu_destino.id_usuario','grupo_usuarios.id_usuario')
                        ->where('gu_destino.id_grupo', $this->selectGrupo2);
                })
                ->delete()
            ;

            DB::table('grupo_usuarios')->where('id_grupo', $this->selectGrupo1)->update(['id_grupo' => $this->selectGrupo2]);
        });

        $this->selectGrupo1 = '';
        $this->selectGrupo2 = '';
        $this->modalEdicionMasiva = false;
        session()->flash('success', "Informacion actualizada correctamente.");
    }

    public function abrirCargaMasiva()
    {
        $this->reset(['archivo', 'erroresExcel']);
        $this->resetValidation();
        $this->modalCargaMasiva = true;
    }

    public function ejecutarCarga(BrevoService $brevo)
    {
        $this->erroresExcel = [];

        $this->validate([
            'archivo' => 'required|file|mimes:xlsx,xls',
        ], [
            'archivo.required' => 'Tienes que subir un archivo.',
            'archivo.mimes' => 'Solo se permiten archivos .xlsx, .xls.',
        ]);

        $idInstitucion = session('id_institucion');
        $columnasEsperadas = ['nombre_usuario', 'email', 'nombre', 'grupos'];

        $contenido = Excel::toCollection(new FilasImport, $this->archivo);
        $hoja = $contenido[0];

        if ($hoja->isEmpty()){
            $this->addError('archivo', 'El archivo Excel está vacío.');
            return;
        }

        // Normalizar encabezados a minúsculas y sin espacios alrededor
        $columnas = $hoja->first()->keys()->map(fn($item) => strtolower(trim((string) $item)))->toArray();

        $faltantes = array_diff($columnasEsperadas, $columnas);

        if (count($faltantes) > 0) {
            $this->addError(
                'archivo',
                'Estructura inválida. Columnas faltantes: ' . implode(', ', $faltantes)
            );
            return;
        }

        // Filtrar filas que tengan al menos una celda con contenido
        $datos = $hoja->filter(fn($fila) => count(array_filter($fila->toArray(), fn($v) => $v !== null && trim((string) $v) !== '')) >= 1);

        if ($datos->isEmpty()){
            $this->addError('archivo', 'El archivo Excel no contiene registros válidos.');
            return;
        }

        // 1. Obtener prefijo institucional
        $institucion = DB::table('instituciones')
            ->where('id','=',$idInstitucion)
            ->select('tag')
            ->first();

        $tag = $institucion?->tag;

        // 2. Precargar grupos válidos de la institución indexados por ID
        $gruposValidosInstitucion = DB::table('grupos')
            ->where('id_institucion', '=', $idInstitucion)
            ->pluck('id', 'id')
            ->toArray();

        // 3. Mapas en memoria para detectar duplicados dentro del mismo Excel
        $usuariosEnArchivo = [];
        $correosEnArchivo = [];

        $index = 2;
        $datosValidados = [];

        foreach ($datos as $fila){
            $info = [];
            foreach ($fila->toArray() as $key => $val){
                $info[strtolower(trim((string) $key))] = $val;
            }

            $nombreUsuario = isset($info['nombre_usuario']) ? trim((string) $info['nombre_usuario']) : '';
            $email = isset($info['email']) ? trim((string) $info['email']) : '';
            $nombre = isset($info['nombre']) ? trim((string) $info['nombre']) : '';
            $gruposRaw = isset($info['grupos']) ? trim((string) $info['grupos']) : '';

            $datosFila = [
                'nombre_usuario' => $nombreUsuario,
                'email'          => $email,
                'nombre'         => $nombre,
                'grupos'         => $gruposRaw,
            ];

            $idsGruposFila = [];

            $validator = Validator::make($datosFila, [
                'nombre_usuario' => 'required|string|max:255|unique:usuarios,nombre_usuario',
                'email' => 'required|email|max:255|unique:usuarios,email',
                'nombre' => 'required|string|max:255',
                'grupos' => 'required|string',
            ], [
                'nombre_usuario.required' => "Fila {$index}: El Nombre de Usuario es obligatorio.",
                'nombre_usuario.max' => "Fila {$index}: El Nombre de Usuario no debe exceder los 255 caracteres.",
                'nombre_usuario.unique' => "Fila {$index}: Nombre de Usuario ya existente en la base de datos.",
                'email.required' => "Fila {$index}: El Email es obligatorio.",
                'email.email' => "Fila {$index}: Email inválido.",
                'email.max' => "Fila {$index}: El Email no debe exceder los 255 caracteres.",
                'email.unique' => "Fila {$index}: Email ya registrado en la base de datos.",
                'nombre.required' => "Fila {$index}: El Nombre es obligatorio.",
                'nombre.max' => "Fila {$index}: El Nombre no debe exceder los 255 caracteres.",
                'grupos.required' => "Fila {$index}: La columna Grupos es obligatoria (debe incluir al menos un ID de grupo).",
            ]);

            $validator->after(function ($validator) use (
                $nombreUsuario,
                $email,
                $gruposRaw,
                $tag,
                $index,
                $gruposValidosInstitucion,
                &$usuariosEnArchivo,
                &$correosEnArchivo,
                &$idsGruposFila
            ) {
                if ($nombreUsuario !== '') {
                    if (isset($usuariosEnArchivo[$nombreUsuario])) {
                        $validator->errors()->add('nombre_usuario', "Fila {$index}: Nombre de Usuario repetido en este archivo.");
                    } else {
                        $usuariosEnArchivo[$nombreUsuario] = true;
                    }
                }

                if ($email !== '') {
                    if (isset($correosEnArchivo[$email])) {
                        $validator->errors()->add('email', "Fila {$index}: Email repetido en este archivo.");
                    } else {
                        $correosEnArchivo[$email] = true;
                    }
                }

                // Prefijo institucional
                if ($tag !== '' && $nombreUsuario !== '' && !str_starts_with($nombreUsuario, $tag)) {
                    $validator->errors()->add('nombre_usuario', "Fila {$index}: El Nombre de Usuario debe iniciar con el prefijo '{$tag}'.");
                }

                // Espacios en nombre de usuario
                if ($nombreUsuario !== '' && str_contains($nombreUsuario, ' ')) {
                    $validator->errors()->add('nombre_usuario', "Fila {$index}: El Nombre de Usuario no puede contener espacios.");
                }

                // Validación de IDs de grupos separados por comas
                if ($gruposRaw !== '') {
                    $partes = array_map('trim', explode(',', $gruposRaw));
                    $partesFiltradas = array_filter($partes, fn($p) => $p !== '');

                    if (empty($partesFiltradas)) {
                        $validator->errors()->add('grupos', "Fila {$index}: Debes indicar al menos un ID de grupo válido.");
                        return;
                    }

                    $idsUnicos = [];

                    foreach ($partesFiltradas as $parte) {
                        if (!ctype_digit($parte)) {
                            $validator->errors()->add(
                                'grupos',
                                "Fila {$index}: El valor '{$parte}' en Grupos no es un ID numérico válido."
                            );
                            continue;
                        }

                        $idGrupo = (int) $parte;

                        if (!isset($gruposValidosInstitucion[$idGrupo])) {
                            $validator->errors()->add(
                                'grupos',
                                "Fila {$index}: El grupo con ID '{$idGrupo}' no existe o no pertenece a esta institución."
                            );
                            continue;
                        }

                        $idsUnicos[$idGrupo] = $idGrupo;
                    }

                    $idsGruposFila = array_values($idsUnicos);
                }
            });

            if ($validator->fails()) {
                $this->erroresExcel = array_merge($this->erroresExcel, $validator->errors()->all());
            } else {
                $datosValidados[] = [
                    'nombre_usuario' => $nombreUsuario,
                    'email' => $email,
                    'nombre' => $nombre,
                    'id_institucion' => $idInstitucion,
                    'grupos_ids' => $idsGruposFila,
                ];
            }

            $index++;
        }

        if (!empty($this->erroresExcel)) {
            $this->reset('archivo');
            return;
        }

        // 4. Transacción masiva y preparación de correos
        $correos = [];

        DB::transaction(function () use ($datosValidados, &$correos) {
            foreach ($datosValidados as $data) {
                $contrasenaOriginal = Str::random(12);
                $gruposIds = $data['grupos_ids'];

                $usuario = Usuario::create([
                    'nombre_usuario' => $data['nombre_usuario'],
                    'email' => $data['email'],
                    'nombre' => $data['nombre'],
                    'contrasena' => Hash::make($contrasenaOriginal),
                    'id_institucion' => $data['id_institucion'],
                ]);

                $relacionesGrupos = array_map(fn($idGrupo) => [
                    'id_usuario' => $usuario->id,
                    'id_grupo'   => $idGrupo,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $gruposIds);

                DB::table('grupo_usuarios')->insert($relacionesGrupos);

                $correos[] = [
                    'email' => $data['email'],
                    'nombre_usuario' => $data['nombre_usuario'],
                    'contrasena' => $contrasenaOriginal,
                ];
            }
        });

        foreach ($correos as $correo) {
            $html = view('emails.usuario_creado', [
                'usuario'    => $correo['nombre_usuario'],
                'contrasena' => $correo['contrasena'],
            ])->render();

            $brevo->send(
                $correo['email'],
                'Tu cuenta Labores fue creada',
                $html,
                $correo['nombre_usuario']
            );
        }

        $this->cerrarCargaMasiva();
        session()->flash('success', 'Información agregada correctamente.');
    }

    public function cerrarCargaMasiva()
    {
        $this->modalCargaMasiva = false;
        $this->reset(['archivo', 'erroresExcel']);
        $this->resetValidation();
    }

    private function obtenerGruposDescendientes(array $gruposRaiz): array
    {
        if (empty($gruposRaiz)){
            return [];
        }

        $todos = $gruposRaiz;
        $frontera = $gruposRaiz;

        while (!empty($frontera)){
            $jerarquiasPadre =
                DB::table('jerarquia')
                ->whereIn('id_grupo', $frontera)
                ->pluck('id')
                ->toArray();

            if (empty($jerarquiasPadre)){
                break;
            }

            $hijos =
                DB::table('jerarquia')
                ->whereIn('id_jerarquia_padre', $jerarquiasPadre)
                ->pluck('id_grupo')
                ->filter()
                ->unique()
                ->diff($todos)
                ->values()
                ->toArray();

            $todos = array_merge($todos, $hijos);
            $frontera = $hijos;
        }

        return array_values(array_unique($todos));
    }

    private function obtenerPermisosDeGrupos(array $gruposIds): array
    {
        if (empty($gruposIds)){
            return [];
        }

        $accesosIds =
            DB::table('grupo_accesos')
            ->whereIn('id_grupo',$gruposIds)
            ->pluck('id_acceso')
            ->unique()
            ->toArray();

        if (empty($accesosIds)){
            return [];
        }

        $filas =
            DB::table('accesos_permisos as ap')
            ->join('permisos as p','p.id','=','ap.id_permiso')
            ->select('p.modulo', 'p.permiso')
            ->whereIn('ap.id_acceso',$accesosIds)
            ->get()
        ;

        $resultado = [];
        foreach ($filas as $fila){
            $resultado[$fila->modulo][$fila->permiso] = true;
        }

        return $resultado;
    }
}