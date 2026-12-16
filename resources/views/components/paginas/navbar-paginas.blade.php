<nav class="bg-white border-b border-gray-100 px-6 py-0 flex justify-between items-center relative z-40 h-16 w-full shadow-sm">
    <div class="flex items-center">
        @if(Route::is('pagina-principal'))
            <div class="flex items-center">
                <img src="{{ asset('images/logos/labores_logo_horizontal_morado.webp') }}" alt="Logo Labores" class="h-14 w-auto object-contain">
            </div>
        @else
            <a href="{{ url('/seleccionar-tipo-usuario') }}" class="flex items-center">
                <img src="{{ asset('images/logos/labores_logo_horizontal_morado.webp') }}" alt="Logo Labores" class="h-14 w-auto object-contain transition-transform duration-300 hover:scale-105">
            </a>
        @endif
    </div>
    <div class="flex items-center gap-4 py-4">
        @if(Route::is('pagina-principal'))
            <a href="{{ url('/login') }}" class="group flex items-center gap-2.5 bg-[#7B1FA3] hover:bg-[#6A1B8E] text-white px-5 py-2.5 rounded-xl transition-all shadow-md active:scale-[0.98]">
                <svg class="w-4 h-4 text-white/90 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>

                <span class="text-xs font-bold tracking-wide">Iniciar Sesión</span>
            </a>
        @endif
    </div>
</nav>