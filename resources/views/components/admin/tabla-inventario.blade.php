@props(['inventarios'])
<div wire:poll.5s class="bg-white rounded-[20px] border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto no-scrollbar">
        <table class="w-full text-left border-collapse min-w-[800px]">
            <thead class="sticky top-0 z-10 bg-gray-50">
                <tr class="border-b border-gray-100 bg-gray-50/50">
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Material</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Laboratorio</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Cantidad Disponible</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Cantidad Total</th>
                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Historial Bajas</th>
                    @if ($laboratorio && (in_array('editar_inventario', $accesos[$index]['permisos']) || in_array('borrar_inventario', $accesos[$index]['permisos'])))
                        <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Acciones</th>
                    @endif
                </tr>
            </thead>
            <!-- En todos los archivos que se va a mostar la informacion la parte del tbody tiene que tener ese id para que funcione el filtro de informacion -->
            <tbody id="informacion-filtrada" class="divide-y divide-gray-50">
                @foreach ($inventarios as $inventario)
                    <tr class="hover:bg-gray-50/50 transition-colors group">
                        <td class="px-6 py-4 text-sm text-black font-medium text-center">{{ $inventario->nombreMaterial }}</td>
                        <td class="px-6 py-4 text-sm text-black font-medium text-center">{{ $inventario->nombreLaboratorio }}</td>
                        <td class="px-6 py-4 text-sm text-black font-medium text-center">{{ $inventario->cantidad_disponible }}</td>
                        <td class="px-6 py-4 text-sm text-black font-medium text-center">{{ $inventario->cantidad_total }}</td>
                        <td class="px-6 py-4 justify-center">
                            <div class="flex justify-center">
                                <button type="button" wire:click="abrirModalHistorial({{ $inventario->id }})"
                                    class="flex items-center gap-2 text-[#7B1FA3] hover:text-white transition-colors">
                                    <div class="p-1.5 bg-purple-100 hover:bg-[#7B1FA3] rounded-lg">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                        </svg>
                                    </div>
                                </button>
                            </div>
                        </td>
                        @if ($laboratorio && (in_array('editar_inventario', $accesos[$index]['permisos']) || in_array('borrar_inventario', $accesos[$index]['permisos'])))
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    @if ($opcionesBorrado)
                                        <div class="seleccionar-registro">
                                            <input type="checkbox" wire:model.live="idsSeleccionados" value="{{ $inventario->id }}" class="check-borrar">
                                        </div>
                                    @else
                                        <div class="acciones flex items-center justify-center gap-2">
                                            @if (in_array('editar_inventario', $accesos[$index]['permisos']))
                                                <!-- Editar -->
                                                <button wire:click="editar({{ $inventario->id }})" class="p-2 text-gray-400 hover:text-blue-500 transition-colors">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                </button>
                                            @endif
                                            
                                            @if (in_array('borrar_inventario', $accesos[$index]['permisos']))
                                                <!-- Eliminar -->
                                                <button type="button" wire:click="eliminar({{ $inventario->id }})" wire:confirm="¿Deseas borrar este inventario?" value="Borrar" class="p-2 text-gray-400 hover:text-red-500 transition-colors">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100">
        {{ $inventarios->withQueryString()->links() }}
    </div>
</div>

@if ($modalHistorial)
    <div id="historial-bajas-modal" class="fixed inset-0 z-[100] overflow-y-auto">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" wire:click="cerrarModalHistorial"></div>

        <div class="flex min-h-full items-center justify-center p-4 sm:p-0">
            <div class="relative w-full max-w-md bg-white rounded-[20px] shadow-2xl overflow-hidden transition-all duration-300" @click.stop>
                <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-black tracking-wider uppercase">
                        Historial de Bajas
                    </h3>
                </div>

                <div class="px-6 py-6 max-h-[65vh] overflow-y-auto space-y-4">
                    @forelse ($registros as $baja)
                        <div class="p-4 bg-gray-50 border border-gray-100 rounded-[20px] shadow-inner space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Cantidad
                                    </p>
                                    <p class="text-sm font-extrabold text-[#7B1FA3]">
                                        {{ $baja->cantidad }}
                                    </p>
                                </div>

                                <div class="text-right">
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                        Fecha
                                    </p>
                                    <p class="text-xs font-semibold text-gray-600">
                                        {{ \Carbon\Carbon::parse($baja->created_at)->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                                    Descripcion
                                </p>
                                <p class="text-sm text-gray-600 leading-relaxed break-words">
                                    {{ $baja->descripcion }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 bg-gray-50 border border-gray-100 rounded-[20px] shadow-inner text-center">
                            <p class="text-sm text-gray-500">
                                No hay bajas registradas.
                            </p>
                        </div>
                    @endforelse
                </div>

                <div class="bg-gray-50 px-6 py-5 flex justify-center">
                    <button type="button" wire:click="cerrarModalHistorial" class="px-10 py-2 bg-[#7B1FA3] text-white text-xs font-bold rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98]">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif