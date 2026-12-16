<div class="flex min-h-screen">
        <!-- Sidebar -->
        @include('admin.alertas-usuarios')
        @include('sidebar-general')

        <!-- Contenedor -->
        <main class="flex-1 flex flex-col overflow-hidden bg-[#F9FAFB]">
            <!-- Header -->
            <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-4 flex justify-between items-center shrink-0">
                <div class="flex items-center gap-4">
                    <button id="abrir-sidebar" class="md:hidden text-gray-700 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div>
                        <h1 class="text-lg md:text-xl font-extrabold text-gray-800 leading-tight">Historial de Usuarios</h1>
                        <p class="hidden sm:block text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                            Administración de Historial de Usuarios
                        </p>
                    </div>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto p-6 no-scrollbar space-y-6">
                <!-- Filtro de Solicitudes -->
                @include('encargado-area.filtro-solicitudes', ['laboratorios' => $laboratorios])

                <!-- Tabla de Historiales -->
                @include('encargado-area.tabla-historiales-alumnos', ['historiales' => $historiales, 'bloqueo' => $limiteBloqueo])
            </div>
        </main>
    </div>