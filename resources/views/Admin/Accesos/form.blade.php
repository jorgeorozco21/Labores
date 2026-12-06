<div class="space-y-4">
    <div>
        <label for="nombre" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nombre</label>
        <input type="text" wire:model="nombre" id="nombre" name="nombre" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all" autocomplete="off">
        @error('nombre') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="descripcion" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Descripcion</label>
        <textarea wire:model="descripcion" id="nombre" name="descripcion" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all" autocomplete="off"></textarea>
        @error('descripcion') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>

    <h3 class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Asignación de Accesos</h3>

    @error('accesosAsignados') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @foreach($estructuraPermisos as $modulo => $acciones)
            <div class="p-4 bg-gray-50 rounded-lg border">
                <h4 class="font-bold text-purple-700 mb-2 capitalize">{{ str_replace('_', ' ', $modulo) }}</h4>
                <div class="space-y-1">
                    @foreach($acciones as $accion)
                        <label class="flex items-center">
                            <input type="checkbox"
                                wire:model="accesosAsignados.{{ $modulo }}.{{ $accion }}"
                                class="rounded text-purple-600 focus:ring-purple-500">
                            <span class="ml-2 capitalize">{{ str_replace('_', ' ', $accion) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="pt-2">
        <button type="submit" value="Crear Grupo"
                class="w-full bg-[#7B1FA3] text-white font-bold py-3 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98]">
                {{ $esEditar ? 'Editar' : 'Agregar' }} Acceso
        </button>
    </div>
</div>