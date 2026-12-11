<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    @include('sidebar-general', ['admin' => $admin])

    @php
        $accesos = session('accesos');

        $index = array_search('informes_de_laboratorios', array_column($accesos, 'modulo'), true);
    @endphp
    
    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-4">
                <button id="abrir-sidebar" class="md:hidden p-2 rounded-xl bg-gray-50 text-[#7B1FA3] hover:bg-purple-50 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div>
                    <h2 class="text-lg md:text-xl font-extrabold text-gray-800 leading-tight">Informes</h1>
                    <p class="hidden sm:block text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                        Administración de Informes - {{ $laboratorio->nombre }}
                    </p>
                </div>
            </div>

            <div class="flex relative gap-2 text-left">
                @if ($laboratorio->tipo == 'mixto')
                    <a href="{{ url('/admin/informes/laboratorios/'.$laboratorio->id.'-laboratorio-computo/computadoras') }}"
                        class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-white bg-[#7B1FA3] hover:bg-[#6A1B8E] active:scale-95 transition-colors">Computadoras</a>
                @endif
                <a href="{{ url('/admin/informes-inventario/laboratorios/'.$laboratorio->id.'-laboratorio-normal') }}"
                    class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-white bg-[#7B1FA3] hover:bg-[#6A1B8E] active:scale-95 transition-colors">Inventarios</a>
                <a href="{{ url('/admin/informes-reportes/laboratorios/'.$laboratorio->id.'-laboratorio-normal') }}"
                    class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-white bg-[#7B1FA3] hover:bg-[#6A1B8E] active:scale-95 transition-colors">Reportes</a>
                    
                @if (in_array('exportar_informacion_solicitudes', $accesos[$index]['permisos']))
                    @include('admin.boton-exportar-excel', ['nombreFuncion' => 'exportarSolicitudes', 'title' => 'Exportar Informes de Materiales'])
                @endif
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 no-scrollbar space-y-8">
            @include('admin.filtro-informes-materiales', ['materiales' => $materiales, 'tipo' => 'Solicitud'])
            @include('admin.tabla-informes-materiales', ['solicitudes' => $solicitudes, 'modalAuditorias' => $modalAuditorias, 'modalMateriales' => $modalMateriales])
        </div>
    </main>
</div>
