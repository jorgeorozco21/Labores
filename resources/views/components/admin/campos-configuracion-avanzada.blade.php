@props(['configuracion'])
<div class="max-w-8xl mx-auto bg-white rounded-2xl p-6 shadow-sm border border-gray-100">

    <!-- Encabezado con Avatar/Badge -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-6 mb-8 border-b border-gray-100 gap-4">
        <div class="flex items-center gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-800 tracking-tight">Configuracion Avanzada</h1>
                <p class="text-sm text-gray-500 font-medium">Gestiona las configuraciones avanzadas del sistema</p>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="space-y-4">
            <h2 class="text-sm font-bold text-[#7B1FA3] uppercase tracking-wider mb-4 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                Usuarios
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label for="bloquear-usuarios" class="block text-sm font-bold text-gray-600">Bloquear Usuarios</label>
                    <div wire:ignore>
                        <input id="bloquear-usuarios" name="limite_bloqueo" type="{{ ($configuracion->limite_bloqueo == -1) ? 'text' : 'number' }}" @if($configuracion->limite_bloqueo != -1) min="1" step="1" @endif wire:model.blur="limiteBloqueo" value="{{ ($configuracion->limite_bloqueo == -1) ? 'Sin limite' : $configuracion->limite_bloqueo }}" autocomplete="off" onfocus="convertirANumero(this)" onblur="convertirATexto(this)" class="w-full bg-gray-50/80 px-4 py-2.5 rounded-xl text-sm font-medium text-gray-800 border border-gray-200 focus:bg-white focus:border-[#7B1FA3] focus:ring-2 focus:ring-purple-100 focus:outline-none transition-all" {{ in_array('editar', $accesos[$index]['permisos']) ? '':'disabled' }}>
                    </div>
                    @error('limiteBloqueo') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <h2 class="text-sm font-bold text-[#7B1FA3] uppercase tracking-wider mb-4 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                Solicitudes
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label for="prestamos" class="block text-sm font-bold text-gray-600">Limite de Solicitudes de Prestamos Permitidas</label>
                    <div wire:ignore>
                        <input id="prestamos" name="limite_solicitudes_prestamos" type="{{ ($configuracion->limite_solicitudes_prestamos == -1) ? 'text' : 'number' }}" @if($configuracion->limite_solicitudes_prestamos != -1) min="1" step="1" @endif wire:model.blur="limiteSolicitudesPrestamos" value="{{ ($configuracion->limite_solicitudes_prestamos == -1) ? 'Sin limite' : $configuracion->limite_solicitudes_prestamos }}" autocomplete="off" onfocus="convertirANumero(this)" onblur="convertirATexto(this)" class="w-full bg-gray-50/80 px-4 py-2.5 rounded-xl text-sm font-medium text-gray-800 border border-gray-200 focus:bg-white focus:border-[#7B1FA3] focus:ring-2 focus:ring-purple-100 focus:outline-none transition-all" {{ in_array('editar', $accesos[$index]['permisos']) ? '':'disabled' }}>
                    </div>
                    @error('limiteSolicitudesPrestamos') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="computo" class="block text-sm font-bold text-gray-600">Limite de Solicitudes de Computo Permitidas</label>
                    <div wire:ignore>
                        <input id="computo" name="limite_solicitudes_computo" type="{{ ($configuracion->limite_solicitudes_computo == -1) ? 'text' : 'number' }}" @if($configuracion->limite_solicitudes_computo != -1) min="1" step="1" @endif wire:model.blur="limiteSolicitudesComputo" value="{{ ($configuracion->limite_solicitudes_computo == -1) ? 'Sin limite' : $configuracion->limite_solicitudes_computo }}" autocomplete="off" onfocus="convertirANumero(this)" onblur="convertirATexto(this)" class="w-full bg-gray-50/80 px-4 py-2.5 rounded-xl text-sm font-medium text-gray-800 border border-gray-200 focus:bg-white focus:border-[#7B1FA3] focus:ring-2 focus:ring-purple-100 focus:outline-none transition-all" {{ in_array('editar', $accesos[$index]['permisos']) ? '':'disabled' }}>
                    </div>
                    @error('limiteSolicitudesComputo') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        @if (in_array('editar', $accesos[$index]['permisos']))
            <div class="flex justify-center pt-2">
                <button type="button" wire:click="guardar" wire:confirm="¿Estás seguro de que quieres guardar estos cambios?" class="inline-flex items-center gap-2 bg-[#7B1FA3] hover:bg-[#6A1B8E] text-white px-6 py-2.5 rounded-xl font-bold text-sm transition-all shadow-sm active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar Cambios
                </button>
            </div>
        @endif
    </div>

    <script>
        function convertirANumero(input){
            if (input.value === 'Sin limite'){
                input.value = '';
                input.type = 'number';
                input.min = '1';
                input.step = '1';
            }
        }

        function convertirATexto(input){
            if (input.value === '') {
                input.type = 'text';
                input.value = 'Sin limite';
            }
        }
    </script>
</div>