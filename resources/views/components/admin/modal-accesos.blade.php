@props(['titulo','modalAccesos','accesos'])
@if ($modalAccesos)
    <div class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-[30px] shadow-2xl w-full max-w-lg relative overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
                <h3 class="font-extrabold text-gray-800">{{ $titulo }}</h3>
                <button wire:click="cerrarModalAccesos" class="text-gray-400 hover:text-red-500 font-bold text-xl transition-colors">✕</button>
            </div>
            <div class="p-8 pt-0 max-h-[80vh] overflow-y-auto">
                @foreach ($accesos as $modulo => $permisos)
                    @if (is_array($permisos) && !empty($permisos))
                        <div class="rounded-2xl border border-gray-100 bg-gray-50/70 p-4">
                            <h4 class="text-sm font-bold text-gray-800 capitalize mb-2">
                                {{ str_replace('_', ' ', (string) $modulo) }}
                            </h4>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($permisos as $permiso)
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                                        {{ str_replace('_', ' ', (string) $permiso) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endif
