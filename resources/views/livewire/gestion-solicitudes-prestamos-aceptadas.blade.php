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
                    <h1 class="text-lg md:text-xl font-extrabold text-gray-800 leading-tight">Solicitudes</h1>
                    <p class="hidden sm:block text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                        Administración de Solicitudes
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" id="abrir-modal" wire:click="abrirModalReporte" class="bg-[#7B1FA3] hover:bg-[#6A1B8E] text-white px-4 md:px-5 py-2 rounded-xl text-xs md:text-sm font-bold transition-all shadow-lg shadow-purple-100 flex items-center gap-2 active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 no-scrollbar space-y-6">
            <!-- Filtro de Solicitudes -->
            @include('encargado-area.filtro-solicitudes', ['laboratorios' => $laboratorios])
            
            <!-- Tabla de Solicitudes Aceptadas -->
            @include('encargado-area.tabla-solicitudes-aceptadas', ['solicitudes' => $solicitudes])
        </div>

        @if ($mostrarModalReporte)
            <div id="material-modal-reporte" class="fixed inset-0 z-[100] overflow-y-auto">
                <div id="fondo-reporte" wire:click="cerrarModalReporte" class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                    <div class="relative transform overflow-hidden rounded-[20px] bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md w-full">
                        <!-- Encabezado -->
                        <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-black tracking-wider uppercase">Reportar Material</h3>
                            <button type="button" id="cerrar-modal-reporte" wire:click="cerrarModalReporte" class="text-gray-400 hover:text-red-500 font-bold text-xl transition-colors cursor-pointer">
                                ✕
                            </button>
                        </div>

                        <div class="px-6 py-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 block">ID de Solicitud</label>
                            <div class="flex gap-2">
                                <select id="opciones-solicitudes" wire:model="idSolicitudReporte" class="w-full px-3 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#7B1FA3] transition-all">
                                    @forelse ($solicitudesEnPrestamo as $solPrestamo)
                                        <option value="{{ $solPrestamo['id'] }}">{{ $solPrestamo['id'] }}</option>
                                    @empty
                                        <option value="">Sin solicitudes en préstamo</option>
                                    @endforelse
                                </select>
                                <button type="button" id="boton-buscar" wire:click="buscarMaterialesSolicitudReporte" @disabled($idSolicitudReporte === '') class="w-1/3 text-xs bg-[#7B1FA3] text-white font-bold px-3 py-2 rounded-2xl hover:bg-[#6A1B8E] disabled:opacity-50 transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                                    Buscar
                                </button>
                            </div>
                        </div>

                        <div class="px-6 py-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 block">Seleccionar Material</label>
                            <div class="flex gap-2">
                                <select id="opciones-materiales-reportar" wire:model="materialReporteNombre" @disabled(count($materialesSolicitudReporte) === 0) class="w-full px-3 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#7B1FA3] disabled:opacity-50 transition-all">
                                    @foreach ($materialesSolicitudReporte as $matRep)
                                        <option value="{{ $matRep['nombre'] }}">{{ $matRep['nombre'] }}</option>
                                    @endforeach
                                </select>
                                <button type="button" id="boton-seleccionar" wire:click="seleccionarMaterialReporte" @disabled(count($materialesSolicitudReporte) === 0) class="w-1/3 text-xs bg-[#7B1FA3] text-white font-bold px-3 py-2 rounded-2xl hover:bg-[#6A1B8E] disabled:opacity-50 transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                                    Seleccionar
                                </button>
                            </div>
                        </div>

                        <div class="px-6 py-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 block">Cantidad</label>
                            <div id="cantidad" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm font-semibold text-gray-700">
                                {{ $cantidadMaximaReporte > 0 ? $cantidadMaximaReporte : '' }}
                            </div>
                        </div>

                        <div class="px-6 py-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 block">Descripción del Problema</label>
                            <textarea id="descripcion" wire:model="descripcionReporte" @disabled($cantidadMaximaReporte <= 0) class="w-full max-h-32 px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#7B1FA3] disabled:opacity-50 transition-all" placeholder="Descripción del problema..."></textarea>
                        </div>

                        <div class="px-6 py-2">
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 block">Cantidad a Reportar</label>
                            <div class="flex items-center justify-center gap-3">
                                @if ($cantidadMaximaReporte > 1)
                                    <button type="button" id="menos" wire:click="decrementarCantidadReporte"class="w-1/3 text-xs bg-[#7B1FA3] text-white font-bold px-2 py-2 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                                        -
                                    </button>
                                @endif

                                <div id="cantidad-reportar" class="w-1/3 px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl text-center font-semibold text-sm">
                                    {{ $cantidadMaximaReporte > 0 ? $cantidadReporte : '' }}
                                </div>

                                @if ($cantidadMaximaReporte > 1)
                                    <button type="button" id="mas" wire:click="incrementarCantidadReporte" class="w-1/3 text-xs bg-[#7B1FA3] text-white font-bold px-2 py-2 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                                        +
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="py-4 flex justify-center mt-2">
                            <button type="button" id="enviar-reporte" wire:click="enviarReporteMaterial" wire:confirm="¿Deseas generar el reporte?" @disabled($cantidadMaximaReporte <= 0) class="px-10 py-2 bg-[#7B1FA3] text-white text-xs font-bold rounded-2xl hover:bg-[#6A1B8E] disabled:opacity-50 transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                                Reportar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </main>
</div>