<div class="space-y-4">
    <!-- Nombre de Usuario -->
    <div>
        <label for="nombre-usuario" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nombre de Usuario</label>
        <input type="text" id="nombre-usuario" name="nombre_usuario" wire:model="nombre_usuario"
                class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all"
                placeholder="tag_complemento" autocomplete="off">
        @error('nombre_usuario') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>
    <!-- Correo Electronico -->
    <div>
        <label for="email" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Email</label>
        <input type="text" id="email" name="email" wire:model="email"
                class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all"
                placeholder="correo@ejemplo.com" autocomplete="off">
        @error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>
    <!-- Nombre Completo -->
    <div>
        <label for="nombre-completo" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nombre Completo</label>
        <input type="text" id="nombre-completo" name="nombre" wire:model="nombre"
                class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl focus:outline-none focus:border-[#7B1FA3] transition-all"
                placeholder="Nombre y Apellidos" autocomplete="off">
        @error('nombre') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>

    <div>
        <label for="laboratorios" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Grupos</label>
        <div class="flex gap-2">
            <select id="laboratorios" wire:model="selectGrupo"
                class="flex-1 px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#7B1FA3] transition-all">
                <option value="">Selecciona un grupo...</option>
                @foreach ($gruposDisponibles as $grupo)
                    <option value="{{ $grupo->id }}">{{ $grupo->nombre }}</option>
                @endforeach 
            </select>

            <button type="button" wire:click="agregarGrupo"
                class="px-4 py-2 bg-[#7B1FA3] text-white font-bold rounded-xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] whitespace-nowrap">
                Agregar
            </button>
        </div>
        @error('gruposSeleccionados') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>

    <div id="laboratorios-agregados" class="max-h-[120px] overflow-y-auto pr-1">
        @foreach ($gruposSeleccionados as $grupo)
            <div class="group flex items-center justify-between p-1 mb-2.5 bg-white hover:bg-[#F5F3FF] border-l-4 border-[#7B1FA3] rounded-r-xl border-gray-100 shadow-sm hover:shadow-md transition-all duration-200">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-gray-800 group-hover:text-[#7B1FA3] transition-colors truncate">
                            {{ $grupo['nombre'] }}
                        </p>
                    </div>
                </div>
                <button type="button" class="eliminar-laboratorio shrink-0 p-1.5 ml-2 text-gray-400 hover:text-red-600 transition-all active:scale-95" 
                        wire:click="eliminarGrupo({{ $grupo['id'] }})" title="Eliminar">
                    ✕
                </button>
            </div>
        @endforeach
    </div>
    
    <!-- Boton de Crear Usuario -->
    <div class="pt-2">
        <button type="submit" 
                class="w-full bg-[#7B1FA3] text-white font-bold py-3 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98]">
            {{ $esEditar ? 'Editar' : 'Crear' }} Usuario
        </button>
    </div>
</div>