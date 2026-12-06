@props(['modalEdicionMasiva','grupos'])

@if ($modalEdicionMasiva)
    <div id="modal-edicion-masiva" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-[30px] shadow-2xl w-full max-w-lg relative overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
                <h3 class="font-extrabold text-gray-800">Cambiar Grupo</h3>
                <button wire:click="cerrarModalEdicionMasiva" id="cerrar-modal-edicion-masiva" class="text-gray-400 hover:text-red-500 font-bold text-xl transition-colors">✕</button>
            </div>
            <!-- Form de Agregar Usuario -->
            <div class="p-8 pt-0 max-h-[80vh] overflow-y-auto">
                <div class="space-y-4">
                    <div>
                        <label for="grupo-actual" id="label-grupo" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Grupo Actual</label>
                        <select id="grupo-actual" wire:model="selectGrupo1" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#6A1B8E] transition-all">
                            <option value="">Selecciona un grupo...</option>
                            @foreach ($gruposDisponibles as $grupo)
                                <option value="{{ $grupo->id }}">{{ $grupo->nombre }}</option>
                            @endforeach
                        </select>
                        @error('selectGrupo1') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="grupo-nuevo" id="label-grupo" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Grupo Nuevo</label>
                        <select id="grupo-nuevo" wire:model="selectGrupo2" class="w-full px-4 py-2 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#6A1B8E] transition-all">
                            <option value="">Selecciona un grupo...</option>
                            @foreach ($gruposDisponibles as $grupo)
                                <option value="{{ $grupo->id }}">{{ $grupo->nombre }}</option>
                            @endforeach
                        </select>
                        @error('selectGrupo2') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                    <div class="pt-2">
                        <button wire:click="edicionMasiva" class="w-full bg-[#6A1B8E] text-white font-bold py-3 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98]">
                            Editar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif