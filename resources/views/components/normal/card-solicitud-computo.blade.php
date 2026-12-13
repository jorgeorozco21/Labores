@props(['computadoras'])
<div id="contenedor-tarjetas" wire:poll.5s class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-8 max-w-8xl mx-auto max-h-[calc(100dvh-250px)] overflow-y-auto no-scrollbar">
    @foreach ($computadoras as $com)
        <div wire:key="comp-{{ $com->id }}" wire:click="seleccionarComputadora({{ $com->id }}, @js($com->numero_computadora))" class="tarjeta bg-white p-5 rounded-[20px] border {{ $idComputadoraSeleccionada === $com->id ? 'border-[#7B1FA3] ring-2 ring-[#7B1FA3]/20' : 'border-gray-100' }} shadow-sm flex flex-col hover:shadow-md transition-all duration-300 h-full cursor-pointer">
            <!-- Cantidad de Reportes -->
            <div class="mb-4">
                <span class="bg-[#E0E7FF] text-[#3730A3] text-[10px] font-bold px-3 py-1 rounded-full tracking-wider">
                    {{ $com->cantidad_reportes }} Reportes
                </span>
            </div>

            <!-- Nombre de Computadora -->
            <h3 class="font-bold text-gray-900 text-base leading-tight">
                {{ $com->numero_computadora }}
            </h3>
        </div>
    @endforeach
</div>