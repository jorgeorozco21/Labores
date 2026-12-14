<div class="fixed top-1 left-1/2 -translate-x-1/2 md:left-[57%] md:-translate-x-1/2 z-[200] w-full max-w-5xl px-4 space-y-3">
    @if ($errors->any())
        <div
            wire:key="flash-errors"
            wire:ignore
            x-data="{
                visible: true,
                init() {
                    setTimeout(() => {
                        this.visible = false;
                        setTimeout(() => this.$el.remove(), 500);
                    }, 3000);
                }
            }"
            x-show="visible"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2.5"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-500"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2.5"
            class="bg-red-50 border border-red-100 text-red-600 px-6 py-4 rounded-2xl text-sm shadow-sm"
            role="alert"
        >
            <div class="flex items-center gap-3 mb-1">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="font-bold">Se detectaron errores:</p>
            </div>
            <ul class="list-disc list-inside opacity-80 ml-8">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div
            wire:key="flash-error"
            wire:ignore
            x-data="{
                visible: true,
                init() {
                    setTimeout(() => {
                        this.visible = false;
                        setTimeout(() => this.$el.remove(), 500);
                    }, 3000);
                }
            }"
            x-show="visible"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2.5"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-500"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2.5"
            class="bg-red-50 border border-red-100 text-red-600 px-6 py-4 rounded-2xl text-sm shadow-sm"
            role="alert"
        >
            <div class="flex items-center gap-3 mb-1">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="font-bold">Se detectaron errores:</p>
            </div>
            <ul class="list-disc list-inside opacity-80 ml-8">
                <li>{{ session('error') }}</li>
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div
            wire:key="flash-success"
            wire:ignore
            x-data="{
                visible: true,
                init() {
                    setTimeout(() => {
                        this.visible = false;
                        setTimeout(() => this.$el.remove(), 500);
                    }, 3000);
                }
            }"
            x-show="visible"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2.5"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-500"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2.5"
            class="bg-green-50 border border-green-100 text-green-600 px-6 py-4 rounded-2xl text-sm font-bold shadow-sm flex items-center gap-3"
            role="alert"
        >
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
</div>