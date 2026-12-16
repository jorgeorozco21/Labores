<div>
    @include('admin.alertas-usuarios')

    <a href="{{ route('pagina-principal') }}" class="absolute top-6 left-6 flex items-center gap-2 text-white hover:opacity-80 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        <span class="text-sm font-semibold">Volver</span>
    </a>

    <a href="{{ route('pagina-principal') }}" class="flex items-center justify-center">
        <img src="{{ asset('images/logos/labores_logo_horizontal_morado.webp') }}" alt="Logo Labores" class="h-24 w-auto object-contain transition-transform duration-300 hover:scale-105 brightness-0 invert">
    </a>

    <div class="w-full max-w-[440px] bg-white rounded-[32px] p-10 md:p-12 shadow-2xl shadow-black/20">
        <div class="mb-8">
            <h2 class="text-2xl font-extrabold text-gray-900 mb-1">Inicia Sesión</h2>
            <p class="text-gray-400 text-sm font-medium">Ingresa tus credenciales para acceder.</p>
        </div>

        <form wire:submit="login">
            <div class="space-y-2 mb-6">
                <label for="nombre-usuario" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                    Nombre de Usuario
                </label>
                <input type="text" id="nombre-usuario" wire:model="nombreUsuario"autocomplete="off" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all">
                @error('nombreUsuario')
                    <p class="text-xs text-red-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2 mb-6">
                <label for="contrasena" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">
                    Contraseña
                </label>
                <input type="password" id="contrasena" wire:model="contrasena" autocomplete="off" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all">
                @error('contrasena')
                    <p class="text-xs text-red-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>
            <input type="submit" wire:loading.attr="disabled" wire:target="login" value="Inicia Sesion" class="w-full bg-[#7B1FA3] text-white font-bold py-3 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] cursor-pointer">
        </form>
    </div>
</div>