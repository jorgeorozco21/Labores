@props(['grupos'])
<div class="flex flex-col md:flex-row justify-center items-stretch gap-8 mb-24 max-w-6xl mx-auto px-4">

    @if (!session("bloqueado"))
        @foreach ($grupos as $grupo)
            <div wire:click="activarRoles({{ $grupo['id'] }})" class="block group w-full md:w-1/3">
                <div class="bg-white p-8 rounded-[32px] shadow-sm border border-gray-100 relative overflow-hidden hover:shadow-xl hover:shadow-purple-500/10 transition-all duration-300 h-full min-h-[430px] flex flex-col">
                    <h2 class="text-xl font-bold mb-4 min-h-[56px]">
                        {{ $grupo['nombre'] }}
                    </h2>
                    <h2 class="text-md font-bold mb-4 min-h-[56px]">
                        Permisos
                    </h2>
                    <p class="text-gray-400 text-sm leading-relaxed mb-10">
                        <ul>
                            @foreach($grupo['accesos'] as $acceso)
                                <li class="mb-1">{{ $acceso }}</li>
                            @endforeach
                        </ul>
                    </p>
                    <div class="w-full py-4 bg-gray-100 text-gray-500 rounded-2xl font-bold text-sm flex items-center justify-center gap-2 group-hover:bg-[#6A1B8E] group-hover:text-white transition-all mt-auto">
                        Acceder
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>