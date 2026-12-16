@props(['historiales_pendientes','historiales_pasados'])

<div wire:key="historial-usuario-contenedor" class="max-w-6xl mx-auto bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
    <div class="flex flex-col pb-6 mb-8 border-b border-gray-100 gap-4">
        <div class="flex items-center gap-4">
            <div>
                <h2 class="text-2xl font-black text-gray-800 tracking-tight">Historial de Usuario</h1>
                <p class="text-sm text-gray-500 font-medium">Reportes Pendientes</p>
            </div>
        </div>

        <div class="flex flex-col items-left gap-3">
            @forelse ($historiales_pendientes as $h)
                <button type="button" wire:key="pendiente-{{ $h->id }}" wire:click="abrirModalMateriales({{ $h->id }})" class="group inline-flex items-center gap-2 px-3 py-1.5 bg-purple-50 hover:bg-[#7B1FA3] text-[#7B1FA3] hover:text-white border border-purple-100 rounded-xl transition-all duration-200 cursor-pointer">
                    <span class="px-1.5 py-0.5 text-[10px] font-extrabold bg-purple-200/60 group-hover:bg-white/20 text-[#7B1FA3] group-hover:text-white rounded-md transition-colors">
                        #{{ $h->id }}
                    </span>

                    <span class="text-xs font-bold text-left">
                        {{ $h->descripcion }}
                    </span>
                </button>
            @empty
                <p class="text-xs text-gray-400 font-medium">No hay reportes pendientes.</p>
            @endforelse
        </div>
    </div>

    <div class="flex flex-col pb-6 mb-8 border-b border-gray-100 gap-4">
        <div class="flex items-center gap-4">
            <div>
                <h2 class="text-2xl font-black text-gray-800 tracking-tight">Historial de Usuario</h1>
                <p class="text-sm text-gray-500 font-medium">Reportes Pasados</p>
            </div>
        </div>

        <div class="flex flex-col items-lect gap-3">
            @forelse ($historiales_pasados as $h)
                <button type="button" wire:key="pasado-{{ $h->id }}" wire:click="abrirModalMateriales({{ $h->id }})" class="group inline-flex items-center gap-2 px-3 py-1.5 bg-green-50 hover:bg-green-600 text-green-600 hover:text-white border border-green-100 rounded-xl transition-all duration-200 cursor-pointer">
                    <span class="px-1.5 py-0.5 text-[10px] font-extrabold bg-green-200/60 group-hover:bg-white/20 text-green-600 group-hover:text-white rounded-md transition-colors">
                        #{{ $h->id }}
                    </span>

                    <span class="text-xs font-bold text-left">
                        {{ $h->descripcion }}
                    </span>
                </button>
            @empty
                <p class="text-xs text-gray-400 font-medium">No hay reportes pasados.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal de Lista de Materiales -->
@if ($mostrarModalMateriales)
    <div wire:key="modal-materiales-usuario" id="material-Modal" class="fixed inset-0 z-[100] overflow-y-auto">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" wire:click="cerrarModalMateriales"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative w-full max-w-md bg-white rounded-[20px] shadow-2xl overflow-hidden transition-all duration-300">
                <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-black tracking-wider uppercase">Materiales Solicitados</h3>
                    <p class="text-[14px] font-mono text-gray-400 bg-gray-50 px-2 py-1 rounded-md" id="id-solicitud">
                        #{{ $idSolicitudMateriales }}
                    </p>
                </div>

                <div class="px-6 py-6 max-h-[60vh] overflow-y-auto">
                    <ul id="material-Lista" class="space-y-3">
                        @forelse ($materialesModal as $index => $item)
                            <li wire:key="modal-item-{{ $index }}" class="group flex items-center justify-between p-3.5 bg-white hover:bg-[#F5F3FF] border-l-4 border-[#7B1FA3] rounded-r-xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-200">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="min-w-0 text-left">
                                        <p class="text-sm font-bold text-gray-800 group-hover:text-[#7B1FA3] transition-colors truncate">
                                            {{ $item['nombre'] }}
                                        </p>
                                    </div>
                                </div>

                                <span class="shrink-0 ml-2 px-2.5 py-1 bg-purple-50 group-hover:bg-purple-100/70 text-[#7B1FA3] text-xs font-bold rounded-lg border border-purple-100 transition-colors">
                                    {{ $item['cantidad'] }}
                                </span>
                            </li>
                        @empty
                            <li class="text-sm text-gray-500 text-center py-4">
                                Sin materiales registrados.
                            </li>
                        @endforelse
                    </ul>
                </div>

                <div class="bg-gray-50 px-6 py-4 flex justify-center">
                    <button type="button" wire:click="cerrarModalMateriales" class="px-10 py-2 bg-[#7B1FA3] text-white text-xs font-bold rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif