@props(['reportes'])
<div wire:poll.5s class="bg-white rounded-[20px] border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto overflow-y-auto max-h-[calc(100dvh-300px)] no-scrollbar">
        <table class="w-full text-left border-collapse min-w-[800px]">
            <!-- Encabezado de la Tabla -->
            <thead class="sticky top-0 z-10 bg-gray-50">
                <tr class="border-b border-gray-100 bg-gray-50/50">
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">ID Solicitud</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Computadora</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Laboratorio</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Tipo</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Descripcion</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Reportes Anteriores</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Fecha</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Acciones</th>
                </tr>
            </thead>
            
            <tbody id="contenedor-solicitudes" class="divide-y divide-gray-50">
                @foreach ($reportes as $reporte)
                    <tr class="hover:bg-gray-50/50 transition-colors group">
                        <!-- ID Solicitud -->
                        <td class="px-6 py-4 text-sm text-black text-center font-medium">
                            {{ $reporte->id }}
                        </td>
                        <!-- Numero de computadora -->
                        <td class="px-6 py-4 text-sm text-black text-center font-medium">
                            {{ $reporte->numero_computadora }}
                        </td>

                        <!-- Laboratorio -->
                        <td class="px-6 py-4 text-center text-black text-sm font-medium tracking-tight">
                            {{ $reporte->nombre }}
                        </td>

                        <td class="px-6 py-4 text-black text-sm font-medium text-center uppercase">
                            {{ $reporte->tipo }}
                        </td>

                        <!-- Descripcion -->
                        <td class="px-6 py-4">
                            <div class="flex justify-center">
                                <button type="button" wire:click="abrirModalDescripcion({{ $reporte->id }})" class="flex items-center gap-2 text-[#7B1FA3] hover:text-white transition-colors cursor-pointer" title="Ver Descripción">
                                    <div class="p-1.5 bg-purple-100 hover:bg-[#7B1FA3] rounded-lg transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                        </svg>
                                    </div>
                                </button>
                            </div>
                        </td>
                        
                        <td class="px-6 py-4">
                            <div class="flex justify-center">
                                <button type="button" wire:click="abrirModalReportesAnteriores({{ $reporte->id_computadora }}, {{ $reporte->id }})" class="ver-reportes flex items-center gap-2 text-[#7B1FA3] hover:text-white transition-colors cursor-pointer" title="Ver Reportes Anteriores">
                                    <div class="p-1.5 bg-purple-100 hover:bg-[#7B1FA3] rounded-lg transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                        </svg>
                                    </div>
                                </button>
                            </div>
                        </td>

                        <!-- Fecha -->
                        <td class="px-6 py-4 text-sm text-gray-500 text-center">
                            {{ \Carbon\Carbon::parse($reporte->fecha)->format('d/m/Y') }}
                        </td>

                        <!-- Acciones -->
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-3">
                                <!-- Aprobar Solicitud -->
                                <button type="button" wire:click="aprobarReporteComputo({{ $reporte->id }})" wire:confirm="¿Deseas aprobar esta solicitud?" class="aceptada flex items-center gap-1 px-3 py-1.5 rounded-lg bg-green-50 text-green-600 hover:bg-green-600 hover:text-white transition-all text-xs font-bold cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Aprobar
                                </button>

                                <!-- Rechazar Solicitud -->
                                <button type="button" wire:click="rechazarReporteComputo({{ $reporte->id }})" wire:confirm="¿Deseas rechazar esta solicitud?" class="rechazada flex items-center gap-1 px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all text-xs font-bold cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Rechazar
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal de Descripcion -->
@if ($mostrarModalDescripcion)
    <div id="descripcion-Modal" class="fixed inset-0 z-[100] overflow-y-auto">
        <div wire:click="cerrarModalDescripcion" class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative w-full max-w-md bg-white rounded-[20px] shadow-2xl overflow-hidden transition-all duration-300 text-left">
                <!-- Encabezado -->
                <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-black tracking-wider uppercase">Motivo de la Solicitud</h3>
                    <p class="text-[14px] font-mono text-gray-400 bg-gray-50 px-2 py-1 rounded-md" id="id-solicitud">#{{ $solicitudDescripcionId }}</p>
                </div>

                <div class="px-6 py-8">
                    <div class="relative group">
                        <p class="text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">Descripción del Problema</p>
                        <textarea id="descripcion-solicitud" readonly class="w-full p-5 bg-gray-50 border border-gray-100 rounded-[20px] text-sm text-gray-600 focus:outline-none resize-none h-40 leading-relaxed shadow-inner"placeholder="Descripción">{{ $descripcionModal }}</textarea>
                    </div>
                </div>

                <!-- Botón de Cerrar -->
                <div class="bg-gray-50 px-6 py-5 flex justify-center">
                    <button type="button" wire:click="cerrarModalDescripcion" class="px-10 py-2 bg-[#7B1FA3] text-white text-xs font-bold rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

@if ($mostrarModalReportesAnteriores)
    <div id="reportes-Modal" class="fixed inset-0 z-[100] overflow-y-auto">
        <div wire:click="cerrarModalReportesAnteriores" class="pared-modal fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative w-full max-w-md bg-white rounded-[20px] shadow-2xl overflow-hidden transition-all duration-300 text-left">
                <!-- Encabezado -->
                <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-black tracking-wider uppercase">Reportes</h3>
                    <p class="text-[14px] font-mono text-gray-400 bg-gray-50 px-2 py-1 rounded-md" id="id-solicitud-reportes">#{{ $solicitudReportesId }}</p>
                </div>

                <div id="contenedor-reportes" class="px-6 py-6 h-80 overflow-y-auto space-y-3">
                    @forelse ($reportesAnteriores as $repAnt)
                        <div wire:key="rep-ant-{{ $repAnt->id }}" class="p-3.5 bg-gray-50 border-l-4 border-[#7B1FA3] rounded-r-xl border border-gray-100 space-y-1">
                            <div class="flex items-center justify-between text-[11px] font-bold text-gray-500">
                                <span>Solicitud #{{ $repAnt->id }} · <span class="uppercase text-[#7B1FA3]">{{ $repAnt->tipo }}</span></span>
                                <span>{{ \Carbon\Carbon::parse($repAnt->fecha)->format('d/m/Y') }}</span>
                            </div>
                            <p class="text-xs text-gray-700 leading-relaxed">{{ $repAnt->descripcion }}</p>
                            @if ($repAnt->estado)
                                <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-purple-100 text-[#7B1FA3]">
                                    {{ $repAnt->estado }}
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 text-center py-10">No hay reportes anteriores para esta computadora.</p>
                    @endforelse
                </div>

                <!-- Botón de Cerrar -->
                <div class="bg-gray-50 px-6 py-5 flex justify-center">
                    <button type="button" id="cerrar-modal" wire:click="cerrarModalReportesAnteriores" class="px-10 py-2 bg-[#7B1FA3] text-white text-xs font-bold rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

<script>
    function openMaterialModal(requestId, description) {
        const modal = document.getElementById('descripcion-Modal');
        const idLabel = document.getElementById('id-solicitud');
        const descField = document.getElementById('descripcion-solicitud');

        idLabel.innerText = '#' + requestId;
        descField.value = description;

        // Mostrar modal
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeMaterialModal() {
        const modal = document.getElementById('descripcion-Modal');
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
</script>