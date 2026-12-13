<div class="flex min-h-screen">
    @include('admin.alertas-usuarios')
    <!-- Header -->
    @include('sidebar-general')
    <!-- Contenedor -->
    <main class="flex-1 flex flex-col overflow-hidden bg-[#F9FAFB]">
        <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-4">
                <div class="hidden md:flex justify-center gap-8 text-sm font-semibold self-stretch items-center">
                    @if ($laboratorio->tipo == 'prestamos' || $laboratorio->tipo == 'mixto')
                        <a href="{{ url('/usuario/laboratorios/'.$laboratorio->id.'-laboratorio-prestamos') }}" class="transition-all {{ request()->is('*/solicitudes') ? 'text-[#7B1FA3] border-b-2 border-[#7B1FA3] pb-1' : 'text-gray-400 hover:text-[#7B1FA3] pb-[6px]' }}">
                            Materiales
                        </a>
                    @endif
                    @if ($laboratorio->tipo == 'mixto')
                        <a href="{{ url('/usuario/laboratorios/'.$laboratorio->id.'-laboratorio-computo') }}" class="transition-all {{ request()->is('*/solicitudes') ? 'text-[#7B1FA3] border-b-2 border-[#7B1FA3] pb-1' : 'text-gray-400 hover:text-[#7B1FA3] pb-[6px]' }}">
                            Computo
                        </a>
                    @endif
                    @if ($laboratorio->tipo == 'prestamos' || $laboratorio->tipo == 'mixto')
                        <a href="{{ url('/usuario/laboratorios/'.$laboratorio->id.'-solicitudes') }}" class="transition-all {{ request()->is('*/solicitudes') ? 'text-[#7B1FA3] border-b-2 border-[#7B1FA3] pb-1' : 'text-gray-400 hover:text-[#7B1FA3] pb-[6px]' }}">
                            Solicitudes
                        </a>
                    @endif
                </div>
            </div>
        </header>

        <div class="flex-1 flex flex-col lg:flex-row items-stretch overflow-y-auto">
            <!-- Columna izquierda: Encabezado/Buscador + Cards de Materiales -->
            <div class="flex-1 min-w-0 w-full p-6 md:p-8">
                <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Solicitudes</h2>
                        <p class="text-gray-500 text-sm">Revisa las solicitudes realizadas</p>
                    </div>
                </div>
                <!-- Componente Card Estado de la Solicitud-->
                @include('normal.card-estado-solicitud', ['solicitudes' => $solicitudes, 'solicitudes_eliminadas' => $solicitudes_eliminadas])
            </div>

            <!-- Componente Solicitud de Materiales-->
            <aside class="w-full lg:w-96 shrink-0">
                @include('normal.solicitud')
            </aside>
    </main>

</div>
