<div class="flex h-screen">
    @include('admin.alertas-usuarios')
    <!-- Sidebar -->
    @if (session('tipo') == 'labores') @include('admin-labores.sidebar-labores', ['admin' => $admin]) @else @include('sidebar-general') @endif
    <!-- Contenedor -->
    <main class="flex-1 flex flex-col overflow-hidden bg-[#F9FAFB]">
        <!-- Header -->
        <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-4 flex justify-between items-center shrink-0 md:hidden">
            <div class="flex items-center gap-4">
                <button id="abrir-sidebar" class="md:hidden text-gray-700 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-8 no-scrollbar space-y-8">
            <!-- Componente Perfil -->
            @include('paginas.campos-perfil', ['usuario' => $usuario, 'grupos' => $grupos])

            @if (session("tipo") != "labores" && session('admin') != true)
                @include('paginas.historial-alumno', ['historiales_pendientes' => $historialesPendientes, 'historiales_pasados' => $historialesPasados])
            @endif
        </div>
    </main>
</div>