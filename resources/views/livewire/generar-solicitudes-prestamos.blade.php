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
                        <a href="{{ url("/usuario/laboratorios/{$laboratorio->slug}/laboratorio-prestamos") }}" class="transition-all {{ request()->is('*/solicitudes') ? 'text-[#7B1FA3] border-b-2 border-[#7B1FA3] pb-1' : 'text-gray-400 hover:text-[#7B1FA3] pb-[6px]' }}">
                            Materiales
                        </a>
                    @endif
                    @if ($laboratorio->tipo == 'mixto')
                        <a href="{{ url("/usuario/laboratorios/{$laboratorio->slug}/laboratorio-computo") }}" class="transition-all {{ request()->is('*/solicitudes') ? 'text-[#7B1FA3] border-b-2 border-[#7B1FA3] pb-1' : 'text-gray-400 hover:text-[#7B1FA3] pb-[6px]' }}">
                            Computo
                        </a>
                    @endif
                    @if ($laboratorio->tipo == 'prestamos' || $laboratorio->tipo == 'mixto')
                        <a href="{{ url("/usuario/laboratorios/{$laboratorio->slug}/solicitudes") }}" class="transition-all {{ request()->is('*/solicitudes') ? 'text-[#7B1FA3] border-b-2 border-[#7B1FA3] pb-1' : 'text-gray-400 hover:text-[#7B1FA3] pb-[6px]' }}">
                            Solicitudes
                        </a>
                    @endif
                </div>
            </div>
        </header>

        <!-- Área principal sin padding exterior para que la solicitud llegue al borde -->
        <div class="flex-1 flex flex-col lg:flex-row items-stretch overflow-y-auto">
            <!-- Columna izquierda: Encabezado/Buscador + Cards de Materiales -->
            <div class="flex-1 min-w-0 w-full p-6 md:p-8">
                <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Materiales Disponibles - {{ $laboratorio->nombre }}</h2>
                        <p class="text-gray-500 text-sm">Selecciona los materiales que necesitas</p>
                    </div>

                    <!-- Buscador -->
                    <div class="relative w-full md:w-80">
                        <input type="text" id="buscador" wire:model.live.debounce.300ms="buscador" placeholder="Buscar" class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg bg-white focus:ring-2 focus:ring-[#7B1FA3] outline-none transition" autocomplete="off">
                        <span wire:ignore class="absolute left-3 top-2.5 text-gray-400">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-4.35-4.35m1.85-5.65a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                    </div>
                </div>

                <!-- Componente de las Cards de Materiales -->
                @include('normal.cards-material', ['materiales' => $materiales])
            </div>

            <!-- Columna derecha: Panel de Solicitud pegado al borde -->
            <aside class="w-full lg:w-96 shrink-0">
                @include('normal.solicitud')
            </aside>
        </div>
    </main>
</div>
