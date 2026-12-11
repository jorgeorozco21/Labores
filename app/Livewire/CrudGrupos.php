<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use App\Models\Grupo;
use App\Models\GrupoLaboratorio;
use App\Models\Laboratorio;
use App\Exports\InformacionGruposExport;
use Maatwebsite\Excel\Facades\Excel;

use App\Livewire\Traits\HasBorradoMasivo;
use App\Models\AccesoOperaciones;
use App\Models\GrupoAccesos;
use Illuminate\Validation\Rule;

class CrudGrupos extends Component
{
    use HasBorradoMasivo;

    // Globales
    public $admin;
    public $laboratorios;
    public $accesosAsignados;
    public $gruposUsuarioIds = [];
    public $gruposPermitidosIds = [];
    public $esAdmin = false;
    public $buscador = '';
    public $filtro = '';
    public $laboratoriosSeleccionados = [];
    public $accesosSeleccionados = [];

    // Modal formulario
    public $modalFormulario = false;
    public $esEditar = false;

    // Modal laboratorios
    public $modalLaboratorios = false;
    public $laboratoriosMostrar;

    // Modal Accesos
    public $modalAccesos = false;
    public $accesosMostrar;

    // Campos formulario
    public $idGrupo;
    public $nombre;
    public $selectLaboratorio = '';
    public $selectAcceso = '';

    public function mount()
    {
        $idUsuario = session('id_usuario');

        $this->admin =
            DB::table('usuarios as u')
            ->select(
                'u.id',
                'u.nombre_usuario',
                'u.email',
                'u.id_institucion'
            )
            ->where('u.id', '=', $idUsuario)
            ->first();

        $this->gruposUsuarioIds =
            DB::table('grupo_usuarios')
            ->where('id_usuario', '=', $idUsuario)
            ->pluck('id_grupo')
            ->toArray()
        ;

        $this->gruposPermitidosIds = $this->obtenerGruposDescendientes($this->gruposUsuarioIds);

        $this->esAdmin = (session("admin")) ? true : false;

        $this->laboratorios =
            DB::table('laboratorios as l')
            ->select(
                'l.id',
                'l.nombre'
            )
            ->where('l.id_institucion', '=', session('id_institucion'))
            ->orderBy('l.tipo', 'asc')
            ->orderBy('l.nombre', 'asc')
            ->get()
        ;

        $this->accesosAsignados = 
            DB::table('accesos_operaciones as ao')
            ->select(
                'ao.id', 
                'ao.nombre', 
                'ao.descripcion'
            )
            ->where('ao.id_institucion', '=', session('id_institucion'))
            ->orderBy('ao.nombre', 'asc')
            ->get()
        ;

        $this->cargarGruposDescendientes();
    }

    public function render()
    {
        $query =
            DB::table("grupos as g")
            ->select(
                "g.id",
                "g.nombre"
            )
            ->where("g.id_institucion","=",session("id_institucion"))
            ->when($this->buscador, function ($query){
                $palabras = array_filter(explode(' ', trim($this->buscador)));

                $query->where(function ($queryBuscador) use ($palabras){
                    foreach ($palabras as $palabra){
                        $queryBuscador->orWhere('g.nombre','ilike','%'.$palabra.'%');
                    }
                });
            });

        if (!$this->esAdmin){
            $query->whereIn('g.id', $this->gruposPermitidosIds);
        }

        $grupos = $query->orderBy('g.nombre', 'asc')->paginate(40)->withQueryString();

        return view('livewire.crud-grupos', [
            'grupos' => $grupos
        ]);
    }

    // Reglas de validacion esta se ejecuta cuando se hace this->validate()
    protected function rules()
    {
        return [
            'nombre' => 'required|string|max:255',
            'accesosSeleccionados' => 'required|array|min:1',
            'laboratoriosSeleccionados' => 'required|array|min:1'
        ];
    }

    protected function messages()
    {
        return [
            "nombre.required" => "El Nombre es obligatorio.",
            "nombre.string" => "El Nombre debe ser un texto válido.",
            "nombre.max" => "El Nombre no puede exceder los 255 caracteres.",
            "laboratoriosSeleccionados.required" => "Debes seleccionar al menos un laboratorio.",
            "laboratoriosSeleccionados.min" => "Debes seleccionar al menos un laboratorio.",
            "accesosSeleccionados.required" => "Debes seleccionar al menos un grupo de accesos.",
            "accesosSeleccionados.min" => "Debes seleccionar al menos un grupo de accesos.",
        ];
    }

    // Mostrar Laboratorios
    public function mostrarLaboratorios($id)
    {
        $this->laboratoriosMostrar =
            DB::table("grupo_laboratorios as lg")
            ->join('laboratorios as l','l.id','=','lg.id_laboratorio')
            ->select(
                'lg.id_laboratorio',
                'l.nombre'
            )
            ->where('lg.id_grupo','=',$id)
            ->get()
        ;

        $this->modalLaboratorios = true;
    }

    // Mostrar Accesos
    public function mostrarAccesos($id)
    {
        $this->accesosMostrar =
            DB::table("grupo_accesos as ga")
            ->join("accesos_operaciones as ao","ao.id","=","ga.id_acceso")
            ->select(
                "ao.nombre",
                "ao.descripcion"
            )
            ->where("ga.id_grupo","=",$id)
            ->get()
        ;

        $this->modalAccesos = true;
    }

    public function cerrarModalLaboratorios()
    {
        $this->modalLaboratorios = false;

        $this->laboratoriosMostrar = [];
    }

    public function cerrarModalAccesos()
    {
        $this->modalAccesos = false;

        $this->accesosMostrar = [];
    }

    // Abrir modal de crear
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

        $grupo = Grupo::findOrFail($id);

        $this->idGrupo = $id;
        $this->nombre = $grupo->nombre;
        $this->selectAcceso = $grupo->id_accesos;
        
        $grupoLaboratorios =
            DB::table("grupo_laboratorios as lg")
            ->join('laboratorios as l','l.id','=','lg.id_laboratorio')
            ->select(
                'lg.id_laboratorio',
                'l.nombre'
            )
            ->where('lg.id_grupo','=',$this->idGrupo)
            ->get()
        ;

        foreach ($grupoLaboratorios as $laboratorio){
            $this->laboratoriosSeleccionados[] = ['id' => $laboratorio->id_laboratorio, 'nombre' => $laboratorio->nombre];
        }

        $grupoAccesos =
            DB::table("grupo_accesos as ga")
            ->join('accesos_operaciones as ao','ao.id','=','ga.id_acceso')
            ->select(
                'ga.id_acceso',
                'ao.nombre'
            )
            ->where('ga.id_grupo', '=', $this->idGrupo)
            ->get();

        foreach ($grupoAccesos as $acceso){
            $this->accesosSeleccionados[] = ['id' => $acceso->id_acceso, 'nombre' => $acceso->nombre];
        }

        $this->modalFormulario = true; 
    }

    public function guardar()
    {
        $this->validate();

        $esNuevo = empty($this->idGrupo);

        $grupo = Grupo::updateOrCreate(
            [
                'id' => $this->idGrupo
            ],
            [
                'nombre' => $this->nombre,
                'id_institucion' => session('id_institucion')
            ]
        );

        $idsSeleccionados = array_column($this->laboratoriosSeleccionados, 'id');
        $idsAccesosSeleccionados = array_column($this->accesosSeleccionados, 'id');

        if (!$esNuevo){
            $laboratoriosBD = GrupoLaboratorio::where('id_grupo', $grupo->id)->pluck('id_laboratorio')->toArray();

            foreach ($laboratoriosBD as $idLabBD){
                $indice = array_search($idLabBD, $idsSeleccionados);

                if ($indice !== false){
                    unset($idsSeleccionados[$indice]);
                }else{
                    GrupoLaboratorio::where('id_grupo', $grupo->id)->where('id_laboratorio', $idLabBD)->delete();
                }
            }

            $accesosBD = GrupoAccesos::where('id_grupo', $grupo->id)->pluck('id_laboratorio')->toArray();

            foreach ($accesosBD as $idAcceBD){
                $indice = array_search($idAcceBD, $idsAccesosSeleccionados);

                if ($indice !== false){
                    unset($idsAccesosSeleccionados[$indice]);
                }else{
                    GrupoAccesos::where('id_grupo', $grupo->id)->where('id_acceso', $idAcceBD);
                }
            }
        }

        foreach ($idsSeleccionados as $laboratorio){
            GrupoLaboratorio::create([
                'id_grupo' => $grupo->id,
                'id_laboratorio' => $laboratorio
            ]);
        }

        foreach ($idsAccesosSeleccionados as $acceso){
            GrupoAccesos::create([
                'id_grupo' => $grupo->id,
                'id_acceso' => $acceso
            ]);
        }

        session()->flash('success', $esNuevo ? 'Grupo creado correctamente' : 'Grupo actualizado correctamente');

        $this->limpiarCampos();
        $this->cerrarModal();
    }

    public function agregarLaboratorio()
    {
        if ($this->selectLaboratorio == '') return;

        $band = true;
        foreach ($this->laboratoriosSeleccionados as $indice => $laboratorio){
            if ($laboratorio['id'] == $this->selectLaboratorio){
                $band = false;
                break;
            }
        }
        
        if ($band){
            $laboratorio = Laboratorio::where('id',$this->selectLaboratorio)->first();

            if ($laboratorio){
                $this->laboratoriosSeleccionados[] = [
                    'nombre' => $laboratorio->nombre, 
                    'id' => $laboratorio->id
                ];
            }
        }
    }

    public function agregarAcceso()
    {
        if ($this->selectAcceso == '') return;

        $band = true;
        foreach ($this->accesosSeleccionados as $indice => $acceso){
            if ($acceso['id'] == $this->selectAcceso){
                $band = false;
                break;
            }
        }
        
        if ($band){
            $acceso = AccesoOperaciones::where('id',$this->selectAcceso)->first();

            if ($acceso){
                $this->accesosSeleccionados[] = [
                    'nombre' => $acceso->nombre, 
                    'id' => $acceso->id
                ];
            }
        }
    }

    public function eliminarLaboratorio($id)
    {
        foreach ($this->laboratoriosSeleccionados as $indice => $laboratorio){
            if ($laboratorio['id'] == $id){
                unset($this->laboratoriosSeleccionados[$indice]);
                break;
            }
        }

        $this->laboratoriosSeleccionados = array_values($this->laboratoriosSeleccionados);
    }

    public function eliminarAcceso($id)
    {
        foreach ($this->accesosSeleccionados as $indice => $acceso){
            if ($acceso['id'] == $id){
                unset($this->accesosSeleccionados[$indice]);
                break;
            }
        }

        $this->accesosSeleccionados = array_values($this->accesosSeleccionados);
    }

    // Limpiar campos de formulario
    public function limpiarCampos()
    {
        $this->nombre = '';
        $this->selectLaboratorio = '';
        $this->selectAcceso = '';
        $this->laboratoriosSeleccionados = [];
        $this->accesosSeleccionados = [];
    }

    // Cerrar modal
    public function cerrarModal()
    {
        $this->modalFormulario = false;
        $this->limpiarCampos();
    }

    // Eliminar Grupo
    public function eliminar($id)
    {
        Grupo::findOrFail($id)->delete();

        session()->flash('success', 'Grupo eliminado correctamente.');
    }

    // Selecciona todos los ids
    public function seleccionarTodo()
    {
        $this->idsSeleccionados = 
            DB::table("grupos as g")
            ->select(
                "g.id",
                "g.nombre",
            )
            ->where("g.id_institucion","=",session("id_institucion"))
            ->when($this->buscador, function ($query){
                $palabras = array_filter(explode(' ',trim($this->buscador)));

                $query->where(function ($queryBuscador) use ($palabras){
                    foreach ($palabras as $palabra) {
                        $queryBuscador->orWhere('g.nombre','ilike','%'.$palabra.'%');
                    }
                });
            })
            ->pluck('g.id')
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

        Grupo::whereIn('id', $this->idsSeleccionados)->delete();

        $this->reset('idsSeleccionados', 'opcionesBorrado');

        session()->flash('success', 'Grupos seleccionados eliminados correctamente.');
    }

    // Exportar grupos
    public function exportarGrupos()
    {
        return Excel::download(new InformacionGruposExport(session('id_institucion')), 'informacion_grupos.xlsx');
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
                ->toArray()
            ;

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
                ->toArray()
            ;

            $todos = array_merge($todos, $hijos);
            $frontera = $hijos;
        }

        return array_values(array_unique($todos));
    }

    private function cargarGruposDescendientes(): void
    {
        $idGrupoUsuario = $this->admin->id_grupo ?? null;

        if (!$idGrupoUsuario){
            $this->gruposDescendientesIds = [];
            return;
        }

        $jerarquiaUsuario = 
            DB::table('jerarquia')
            ->where('id_grupo', '=', $idGrupoUsuario)
            ->first()
        ;

        $this->gruposDescendientesIds = $this->obtenerGruposDescendientes($jerarquiaUsuario?->id);
    }
}
