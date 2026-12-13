<div class="flex min-h-screen">
    <!-- Header -->
    @include('sidebar-general')
    <!-- Contenedor -->
    <main class="flex-1 flex flex-col overflow-hidden bg-[#F9FAFB]">
        <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-4">
                <button id="abrir-sidebar" class="md:hidden text-gray-700 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div>
                    <h1 class="text-lg md:text-xl font-extrabold text-gray-800 leading-tight">Laboratorios</h1>
                    <p class="hidden sm:block text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                        Selecciona el laboratorio
                    </p>
                </div>
            </div>
        </header>

        <div class="flex-1 p-8 overflow-hidden">
            <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-8">
                <!-- Buscador -->
                <div class="relative w-80">
                    <input id="buscador" wire:model.live.debounce.300ms="buscador" type="text" placeholder="Buscar" class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-[#7B1FA3] outline-none transition" autocomplete="off">
                        <span class="absolute left-3 top-2.5 text-gray-400">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                    d="M21 21l-4.35-4.35m1.85-5.65a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                </div>
            </div>
            <!-- Componente Card Laboratorio-->
            @include('normal.card-laboratorio', ['laboratorios' => $laboratorios])
        </div>
    </main>
</div>
