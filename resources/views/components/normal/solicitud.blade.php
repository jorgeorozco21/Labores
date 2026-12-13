<!-- Overlay (Movil) -->
<div wire:click="$set('carritoAbierto', false)"class="fixed inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300 lg:hidden {{ $carritoAbierto ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none' }}"></div>

<aside id="cart" class="fixed lg:static bottom-0 right-0 w-full lg:w-[380px] h-[75vh] lg:h-[90vh] bg-white border-t lg:border-t-0 lg:border-l
    border-gray-100 p-6 flex flex-col shadow-[-10px_0_20px_-5px_rgba(0,0,0,0.1)] rounded-t-3xl lg:rounded-none transition-transform duration-300 ease-out {{ $carritoAbierto ? 'translate-y-0' : 'translate-y-full lg:translate-y-0' }}">
    <!-- Header -->
    <div class="mb-8">
        <div class="flex items-center gap-3 mb-2">
            <span class="text-[#7B1FA3]">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M5 8h14l-1 12H6L5 8zm3 0V6a4 4 0 118 0v2" />
                </svg>
            </span>
            <h2 class="text-xl font-extrabold text-gray-800">Solicitud</h2>
        </div>

        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full bg-[#7B1FA3] w-full"></div>
        </div>

        <p class="text-[10px] text-gray-400 mt-2">
            Agrega todos los materiales para finalizar la solicitud
        </p>
    </div>

    <!-- Cards de Items -->
    <div id="contenedor-materiales-solicitar" class="flex-1 overflow-y-auto space-y-4 pr-2">
        @forelse ($materialesSeleccionados as $item)
            <div wire:key="sel-{{ $item['id'] }}" class="p-4 bg-[#F7F6F8] rounded-2xl border border-gray-100 relative group hover:shadow-md hover:border-gray-200 transition-all cursor-default">
                @if ($esVistaMateriales)
                    <button type="button" wire:click="eliminarMaterial({{ $item['id'] }})" class="eliminar-material absolute top-3 right-3 text-gray-300 hover:text-red-500 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif

                <p class="text-sm font-bold text-gray-800 pr-6 mb-3">{{ $item['nombre'] }}</p>

                @if ($esVistaMateriales)
                    @if ($item['tipo'] === 'prestamos por unidad')
                        <div class="inline-flex items-center justify-center w-10 h-10 bg-white border border-gray-200 rounded-xl shadow-sm">
                            <span class="text-sm font-bold text-gray-700">{{ $item['cantidad'] }}</span>
                        </div>
                    @else
                        <div class="flex items-center bg-white border border-gray-200 rounded-xl w-fit shadow-sm overflow-hidden">
                            <button type="button" wire:click="cambiarCantidad({{ $item['id'] }}, 'res')" class="px-3 py-1.5 text-gray-400 hover:bg-gray-50 border-r transition-colors">-</button>
                            <span class="px-5 py-1.5 text-sm font-bold text-gray-700">{{ $item['cantidad'] }}</span>
                            <button type="button" wire:click="cambiarCantidad({{ $item['id'] }}, 'sum')" class="px-3 py-1.5 text-gray-400 hover:bg-gray-50 border-l transition-colors">+</button>
                        </div>
                    @endif
                @else
                    <div class="inline-flex items-center justify-center w-10 h-10 bg-white border border-gray-200 rounded-xl shadow-sm">
                        <span class="text-sm font-bold text-gray-700">{{ $item['cantidad'] }}</span>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-xs text-gray-400 text-center py-8">No has agregado materiales aún.</p>
        @endforelse
    </div>

    <!-- Footer -->
    <div class="border-t border-gray-100">
        @if ($esVistaMateriales)
            <button
                wire:key="btn-enviar-solicitud"
                type="button"
                wire:confirm="¿Deseas realizar la solicitud?"
                wire:click="enviarSolicitud"
                wire:loading.attr="disabled"
                wire:target="enviarSolicitud"
                class="w-full mt-4 bg-purple-700 hover:bg-[#7B1FA3] disabled:opacity-60 text-white py-4 rounded-2xl font-bold transition-all cursor-pointer">
                <span wire:loading.remove wire:target="enviarSolicitud">Enviar Solicitud</span>
                <span wire:loading wire:target="enviarSolicitud">Enviando...</span>
            </button>
        @else
            <button
                wire:key="btn-cancelar-solicitud"
                type="button"
                id="eliminar-solicitud"
                wire:click="cancelarSolicitud"
                wire:confirm="¿Deseas cancelar la solicitud?"
                @disabled(!($puedeCancelar ?? false))
                class="w-full mt-4 py-4 rounded-2xl font-bold transition-all text-white {{ ($puedeCancelar ?? false) ? 'bg-purple-700 hover:bg-[#7B1FA3] cursor-pointer' : 'bg-gray-400 cursor-not-allowed' }}">
                Cancelar Solicitud
            </button>
        @endif
    </div>
</aside>

@if ($esVistaMateriales)
    <!-- Botón de Ver Solicitud (Móvil) -->
    <button type="button" wire:click="$set('carritoAbierto', true)" class="fixed bottom-6 right-6 lg:hidden bg-purple-700 text-white p-4 rounded-full shadow-xl transition-opacity duration-300 {{ $carritoAbierto ? 'opacity-0 pointer-events-none' : 'opacity-100' }}">
        <span class="text-white">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M5 8h14l-1 12H6L5 8zm3 0V6a4 4 0 118 0v2" />
            </svg>
        </span>
    </button>
@endif