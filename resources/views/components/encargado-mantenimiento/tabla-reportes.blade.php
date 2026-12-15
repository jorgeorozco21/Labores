@props(['reportes'])
<div wire:poll.5s class="bg-white rounded-[20px] border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto overflow-y-auto max-h-[calc(100dvh-150px)] no-scrollbar">
        <table class="w-full text-left border-collapse min-w-[800px]">
            <!-- Encabezado de la Tabla -->
            <thead class="sticky top-0 z-10 bg-gray-50">
                <tr class="border-b border-gray-100 bg-gray-50/50">
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">ID</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">No. Computadora</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Laboratorio</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Tipo</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Descripcion</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Fecha</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Estado actual</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Proximo estado</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Acciones</th>
                </tr>
            </thead>
            
            <tbody id="contenedor-reportes" class="divide-y divide-gray-50">
                @foreach ($reportes as $reporte)
                    <tr class="hover:bg-gray-50/50 transition-colors group">
                        <td class="px-6 py-4 text-sm text-black text-center font-medium">
                            {{ $reporte->id }}
                        </td>

                        <td class="px-6 py-4 text-sm text-black text-center font-medium">
                            {{ $reporte->numero_computadora }}
                        </td>

                        <!-- Material Dañado -->
                        <td class="px-6 py-4 text-center text-black text-sm font-medium tracking-tight">
                            {{ $reporte->nombre }}
                        </td>

                        <td class="px-6 py-4 text-sm text-black uppercase text-center font-medium">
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

                        <!-- Fecha -->
                        <td class="px-6 py-4 text-sm text-gray-500 text-center">
                            {{ \Carbon\Carbon::parse($reporte->fecha)->format('d/m/Y') }}
                        </td>

                        <!-- Estado del Reporte -->
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center">
                                <span class="px-3 py-1 bg-green-50 text-green-600 text-[10px] font-bold rounded-lg border border-green-100 uppercase">
                                    {{ $reporte->estado }}
                                </span>
                            </div>
                        </td>

                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center">
                                @if ($reporte->estado == 'aceptada' || $reporte->estado == 'reprogramado' || $reporte->estado == 'baja rechazada')
                                    <span class="px-3 py-1 bg-orange-50 text-orange-600 text-[10px] font-bold rounded-lg border border-orange-100 uppercase">
                                        En proceso
                                    </span>

                                    <button type="button" wire:confirm="¿Deseas actualizar este reporte?" wire:click="actualizarReporte({{ $reporte->id }},'en proceso')" wire:confirm="¿Deseas actualizar este reporte?" class="completar px-3 py-1 bg-[#7B1FA3] text-white rounded-xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] ml-2 cursor-pointer" title="Marcar como completado">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                @endif

                                @if ($reporte->estado == 'en proceso')
                                    <span class="px-3 py-1 bg-orange-50 text-orange-600 text-[10px] font-bold rounded-lg border border-orange-100 uppercase">
                                        Reparado
                                    </span>
                                    
                                    <button type="button" wire:confirm="¿Deseas actualizar este reporte?" wire:click="actualizarReporte({{ $reporte->id }},'reparado')" wire:confirm="¿Deseas actualizar este reporte?" class="completar px-3 py-1 bg-[#7B1FA3] text-white rounded-xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] ml-2 cursor-pointer" title="Marcar como completado">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                @endif
                            </div>
                        </td>

                        <td class="px-6 py-4 text-center">
                            @if ($reporte->estado != 'aceptada' && $reporte->estado != 'reprogramado' && $reporte->estado != 'baja rechazada')
                                <button type="button" wire:click="abrirModalBaja({{ $reporte->id }})" class="reportar flex items-center gap-1 px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all text-xs font-bold cursor-pointer">
                                    Dar de baja
                                </button>
                            @endif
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

<!-- Modal de Baja de Equipo -->
@if ($mostrarModalBaja)
    <div id="baja-equipo-modal" class="fixed inset-0 z-[100] overflow-y-auto">
        <div wire:click="cerrarModalBaja" class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative w-full max-w-md bg-white rounded-[20px] shadow-2xl overflow-hidden transition-all duration-300 text-left">
                <!-- Encabezado -->
                <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-black tracking-wider uppercase">Solicitar Dar de Baja Equipo</h3>
                    <p class="text-[14px] font-mono text-red-600 bg-red-50 px-2 py-1 rounded-md">#{{ $reporteBajaId }}</p>
                </div>

                <form wire:submit.prevent="solicitarBaja">
                    <div class="px-6 py-6">
                        <div class="relative group">
                            <label for="motivo-baja" class="block text-left text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">
                                Motivo / Descripción de la Baja
                            </label>
                            <textarea id="motivo-baja" wire:model.defer="motivoBaja" rows="4" required class="w-full p-4 bg-gray-50 border border-gray-200 rounded-[20px] text-sm text-gray-700 focus:outline-none focus:border-red-400 focus:bg-white resize-none h-36 leading-relaxed shadow-inner transition-colors" placeholder="Describe por qué se da de baja el equipo (daño irreparable, obsolescencia, componente quemado, etc.)..."></textarea>

                            @error('motivoBaja')
                                <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="bg-gray-50 px-6 py-4 flex items-center justify-end gap-3">
                        <button type="button" wire:click="cerrarModalBaja" class="px-5 py-2 bg-white border border-gray-200 text-gray-600 text-xs font-bold rounded-2xl hover:bg-gray-100 transition-all cursor-pointer">
                            Cancelar
                        </button>

                        <button type="submit" class="px-6 py-2 bg-red-600 text-white text-xs font-bold rounded-2xl hover:bg-red-700 transition-all shadow-lg shadow-red-100 active:scale-[0.98] cursor-pointer disabled:opacity-50">
                            Solicitar Baja
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif