<div class="space-y-6">
    <div class="flex flex-col md:flex-row items-end gap-4 mb-6 bg-white p-6 rounded-[20px] border border-gray-100 shadow-sm w-full">
        <div class="flex flex-col flex-1 w-full">
            <label for="opciones-analisis" class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">
                Escoger Analisis
            </label>
            <select id="opciones-analisis" wire:model.live="tipoAnalisis" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#7B1FA3] appearance-none cursor-pointer">
                <option value="Sin Filtro"></option>
                <optgroup label="Infraestructura y Estado">
                    <option value="distribucion-tipos-laboratorios">Distribucion de Tipos de Laboratorios</option>
                    <option value="distribucion-equipos-computo">Laboratorios con mas / menos Equipos de Computo</option>
                </optgroup>
                <optgroup label="Inventario y Materiales">
                    <option value="distribucion-materiales">Materiales en un Laboratorio</option>
                    <option value="materiales-mas-reportes">Materiales con mas reportes de fallas</option>
                    <option value="estados-computadoras">Estados de las Computadoras</option>
                    <option value="computadoras-inactivas">Laboratorios con mayor cantidad de computadoras inactivas</option>
                    <option value="errores-computo">Errores mas Comunes en Equipos de Computo</option>
                </optgroup>
                <optgroup label="Solicitudes y Reportes">
                    <option value="laboratorios-mas-menos-solicitudes">Laboratorios de Prestamos con mas / menos Solicitudes</option>
                    <option value="laboratorios-mas-menos-reportes">Laboratorios de Computo con mas / menos Reportes</option>
                    <option value="materiales-mas-menos-solicitados">Materiales mas / menos solicitados en toda la institucion</option>
                    <option value="materiales-mas-menos-solicitados-laboratorio">Materiales mas / menos solicitados en un Laboratorio</option>
                    <option value="computadoras-mas-fallas">Cantidad de Fallas en los Equipos de Computo</option>
                </optgroup>
            </select>
        </div>

        @if (!empty($laboratoriosDisponibles))
            <select id="opciones-extra" wire:model="laboratorioId" class="w-full md:w-72 px-4 py-2.5 bg-gray-50 border border-gray-100 rounded-xl text-sm focus:outline-none focus:border-[#7B1FA3] appearance-none cursor-pointer">
                @foreach ($laboratoriosDisponibles as $lab)
                    <option value="{{ $lab->id }}">{{ $lab->nombre }}</option>
                @endforeach
            </select>
        @endif

        <button type="button" wire:click="generarAnalisis" wire:loading.attr="disabled" class="w-full md:w-44 flex-shrink-0 bg-[#7B1FA3] text-white font-bold py-3 rounded-2xl hover:bg-[#6A1B8E] transition-all shadow-lg shadow-purple-100 active:scale-[0.98] disabled:opacity-60">
            <span wire:loading.remove wire:target="generarAnalisis">Analisis</span>
            <span wire:loading wire:target="generarAnalisis">Cargando...</span>
        </button>

        @if (!empty($datosGraficas))
            <button type="button" wire:click="exportarExcel" wire:loading.attr="disabled" class="w-full md:w-36 flex-shrink-0 bg-emerald-600 text-white font-bold py-3 rounded-2xl hover:bg-emerald-700 transition-all shadow-lg shadow-emerald-100 active:scale-[0.98] disabled:opacity-60">
                <span wire:loading.remove wire:target="exportarExcel">Exportar Excel</span>
                <span wire:loading wire:target="exportarExcel">Generando...</span>
            </button>
        @endif
    </div>

    <div wire:ignore class="overflow-y-auto max-h-[calc(100dvh-250px)] no-scrollbar">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center w-full">
            <div id="grafica-barras" style="min-height: 350px; width: 100%;" class="hidden bg-white p-5 rounded-[20px] border border-gray-100 shadow-sm hover:shadow-xl hover:shadow-purple-500/10 transition-all duration-300 h-full w-full mx-auto"></div>
            <div id="grafica-barras-extra" style="min-height: 350px; width: 100%;" class="hidden bg-white p-5 rounded-[20px] border border-gray-100 shadow-sm hover:shadow-xl hover:shadow-purple-500/10 transition-all duration-300 h-full w-full mx-auto"></div>
            <div id="grafica-pastel" style="min-height: 350px; width: 100%;" class="hidden bg-white p-5 rounded-[20px] border border-gray-100 shadow-sm hover:shadow-xl hover:shadow-purple-500/10 transition-all duration-300 h-full w-full mx-auto"></div>
            <div id="grafica-dona" style="min-height: 350px; width: 100%;" class="hidden bg-white p-5 rounded-[20px] border border-gray-100 shadow-sm hover:shadow-xl hover:shadow-purple-500/10 transition-all duration-300 h-full w-full mx-auto"></div>
        </div>
    </div>

    @script
    <script>
        Livewire.on('graficas-actualizadas', (payload) => {
            const raw = Array.isArray(payload) ? payload[0] : payload;
            const datos = raw?.datos ?? raw;
            if (typeof window.renderizarAnalisisDatos === 'function') {
                window.renderizarAnalisisDatos(datos);
            }
        });
    </script>
    @endscript
</div>