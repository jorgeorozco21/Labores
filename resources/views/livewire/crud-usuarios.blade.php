<div class="flex h-screen overflow-hidden">
    @include('alertas-normales')
    @include('admin.alertas-carga-masiva')

    <!-- Sidebar -->
    @include('sidebar-general', ['admin' => $admin])

    @php
        $accesos = session('accesos');

        $index = array_search('usuarios', array_column($accesos, 'modulo'), true);
    @endphp

    <main class="relative flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-4">
                <button id="abrir-sidebar" class="md:hidden text-gray-700 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div>
                    <h2 class="text-lg md:text-xl font-extrabold text-gray-800 leading-tight">Usuarios</h1>
                    <p class="hidden sm:block text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                        Administración de Usuarios
                    </p>
                </div>
            </div>

            <!-- Boton con Opciones-->
            <div class="relative flex gap-2 text-left" id="dropdown-container">
                @php
                    $opciones = [];

                    if (in_array('crear', $accesos[$index]['permisos'])){
                        $opciones[] = ['nombreFuncion' => 'crear', 'texto' => 'Nuevo Usuario', 'path' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'];
                        $opciones[] = ['nombreFuncion' => 'abrirCargaMasiva', 'texto' => 'Carga Masiva', 'path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'];
                    }

                    if (in_array('editar', $accesos[$index]['permisos'])){
                        $opciones[] = ['nombreFuncion' => 'abrirModalEdicionMasiva', 'texto' => 'Edicion Masiva', 'path' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0z M12 14a7 7 0 00-7 7h5 M13.5 21l6.5-6.5a1.5 1.5 0 012.121 2.121L15.621 23H13.5v-2z'];
                    }
                @endphp

                @if (in_array('crear', $accesos[$index]['permisos']) || in_array('editar', $accesos[$index]['permisos']))
                    @include('admin.menu-desplegable', ['opciones' => $opciones])
                @endif

                @if (in_array('exportar', $accesos[$index]['permisos']))
                    @include('admin.boton-exportar-excel', ['nombreFuncion' => "exportarUsuarios", 'title' => "Exportar Usuarios"])
                @endif

                @if (in_array('borrar', $accesos[$index]['permisos']))
                    @include('admin.boton-eliminar')
                @endif
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 no-scrollbar space-y-6">
            <!-- Filtros -->
            @include("admin.filtro-usuarios", ["grupos" => $gruposDisponibles])

            <!-- Tabla de Usuarios -->
            @include("admin.tabla-usuarios", ["usuarios" => $usuarios, "bloqueo" => $bloqueo])
        </div>

        @if (in_array('borrar', $accesos[$index]['permisos']))
            @include('admin.opciones-borrado')
        @endif
    </main>

    <!-- Modal edicion masiva -->
    @if (in_array('editar', $accesos[$index]['permisos']))
        @include("admin.modal-edicion-masiva", ["modalEdicionMasiva" => $modalEdicionMasiva, "grupos" => $gruposDisponibles])
    @endif

    <!-- Modal Crear o Editar Usuario  -->
    @if (in_array('crear', $accesos[$index]['permisos']))
        <x-admin.modal-nuevo titulo="Usuario" nombreFuncion="guardar" modalFormulario="{{ $modalFormulario }}" esEditar="{{ $esEditar }}">
            @include('Admin.Usuario.form', ['esEditar' => $esEditar, 'grupos' => $gruposDisponibles])
        </x-admin.modal-nuevo>

        <!-- Modal de Carga Masiva -->
        <x-admin.modal-carga-masiva subtitulo="Importar Usuarios" nombreFuncion="ejecutarCarga" nombreFuncionCerrar="cerrarCargaMasiva"  modalCargaMasiva="{{ $modalCargaMasiva }}" />
    @endif
</div>

