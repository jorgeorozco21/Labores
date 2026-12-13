@props(['admin'])

<aside id="sidebar" wire:ignore class="fixed md:relative inset-y-0 left-0 z-50 w-64 bg-white h-dvh flex flex-col border-r border-gray-100 transform sidebar-no-transition">
    @php
        $accesos = session('accesos');
    @endphp
    
    <button id="toggle-collapse" class="hidden md:flex absolute top-1/2 -right-4 -translate-y-1/2 z-50 items-center justify-center w-8 h-8 rounded-full bg-white border border-gray-200 shadow-md hover:bg-[#7B1FA3] hover:text-white transition-all duration-300">
        <svg id="icono-flecha" class="w-5 h-5 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
    </button>

    <div class="relative flex items-center justify-center w-full h-20 overflow-hidden">
        <a href="{{ url((session('admin') == true) ? $accesos[0]['url'] : '/seleccionar-tipo-usuario') }}" class="flex items-center justify-center">
            <img id="logo-grande" src="{{ asset('images/logos/labores_logo_horizontal_morado.webp') }}" class="absolute h-16 left-5 opacity-100 scale-100 transition-all duration-300 ease-in-out" alt="Logo">
            <img id="logo-pequeno" src="{{ asset('images/logos/labores_icono_morado.webp') }}" class="absolute h-10 w-10 opacity-0 scale-75 transition-all duration-300 ease-in-out" alt="Icono">
        </a>

        <button id="cerrar-sidebar" class="md:hidden absolute right-4 p-1 text-gray-400 hover:text-red-500 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
        @foreach ($accesos as $acceso)
            @php
                $rutaLimpia = ltrim($acceso['url'], '/');
                $estaActivo = $rutaLimpia !== '' && $rutaLimpia !== '#' ? (request()->is($rutaLimpia) || request()->is($rutaLimpia . '/*')) : false;
            @endphp

            <a href="{{ url($acceso['url']) }}" title="{{ $acceso['span'] }}"
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 group {{ $estaActivo ? 'bg-[#F5F3FF] text-[#7B1FA3]' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800' }}">
                <svg class="w-5 h-5 shrink-0 {{ $estaActivo ? 'text-[#7B1FA3]' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $acceso['path'] }}" />
                </svg>
                <span class="sidebar-text text-sm font-semibold">{{ $acceso['span'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="p-2 border-t border-gray-100">
        <div id="perfil-sidebar" class="flex items-center justify-between p-2 rounded-xl hover:bg-gray-50 transition-all duration-300 group">
            <a href="{{ url('/perfil') }}" class="flex items-center gap-3 pr-1 min-w-0">
                <div id="info-usuario" class="leading-tight min-w-0 transition-all duration-300">
                    <p class="text-[10px] text-gray-400 truncate" title="{{ session('email') }}">
                        {{ session('email') }}
                    </p>
                </div>
            </a>
            
            <form id="logout-sidebar" action="{{ url('/logout') }}" method="POST" class="border-l pl-2 border-gray-100 transition-all duration-300" title="Cerrar Sesión">
                @csrf
                <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>

<style>
    .sidebar-no-transition,
    .sidebar-no-transition * {
        transition: none !important;
    }

    .sidebar-ready {
        transition: width 0ms ease, transform 0ms ease;
    }
</style>

<script>
(function () {

    const aside = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const btnAbrir = document.getElementById('abrir-sidebar');
    const btnCerrar = document.getElementById('cerrar-sidebar');

    const toggleCollapse = document.getElementById('toggle-collapse');

    const infoUsuario = document.getElementById('info-usuario');
    const logoutSidebar = document.getElementById('logout-sidebar');
    const perfilSidebar = document.getElementById('perfil-sidebar');

    const textos = document.querySelectorAll('.sidebar-text');

    const logoGrande = document.getElementById('logo-grande');
    const logoPequeno = document.getElementById('logo-pequeno');

    let colapsado = localStorage.getItem('sidebarColapsado') === 'true';

    function abrirSidebar() {
        aside.classList.remove('-translate-x-full');

        if (overlay) {
            overlay.classList.remove('hidden');
        }

        if (btnAbrir) {
            btnAbrir.classList.add('opacity-0', 'pointer-events-none');
        }

        document.body.classList.add('overflow-hidden');
    }

    function cerrarSidebar() {
        aside.classList.add('-translate-x-full');

        if (overlay) {
            overlay.classList.add('hidden');
        }

        if (btnAbrir) {
            btnAbrir.classList.remove('opacity-0', 'pointer-events-none');
        }

        document.body.classList.remove('overflow-hidden');
    }

    function toggleSidebar() {
        const oculto = aside.classList.contains('-translate-x-full');

        if (oculto) {
            abrirSidebar();
        } else {
            cerrarSidebar();
        }
    }

    if (btnAbrir) {
        btnAbrir.addEventListener('click', toggleSidebar);
    }

    if (btnCerrar) {
        btnCerrar.addEventListener('click', cerrarSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', cerrarSidebar);
    }

    function colapsarSidebar(guardar = true) {
        aside.classList.remove('w-64');
        aside.classList.add('w-20');

        textos.forEach(texto => {
            texto.classList.add('hidden');
        });

        document.querySelectorAll('nav a').forEach(link => {
            link.classList.add('justify-center');
        });

        if (infoUsuario) {
            infoUsuario.classList.add('hidden');
        }

        if (logoutSidebar) {
            logoutSidebar.classList.remove('border-l', 'pl-2');
        }

        const iconoFlecha = document.getElementById('icono-flecha');

        if (iconoFlecha) {
            iconoFlecha.classList.add('rotate-180');
        }

        colapsado = true;

        if (guardar) {
            localStorage.setItem('sidebarColapsado', 'true');
        }

        if (logoGrande) {
            logoGrande.classList.remove('opacity-100', 'scale-100');
            logoGrande.classList.add('opacity-0', 'scale-75');
        }

        if (logoPequeno) {
            logoPequeno.classList.remove('opacity-0', 'scale-75');
            logoPequeno.classList.add('opacity-100', 'scale-100');
        }

        if (perfilSidebar) {
            perfilSidebar.classList.remove('flex-row', 'justify-between');
            perfilSidebar.classList.add(
                'flex-col',
                'justify-center',
                'gap-2'
            );
        }
    }

    function expandirSidebar(guardar = true) {
        aside.classList.remove('w-20');
        aside.classList.add('w-64');

        textos.forEach(texto => {
            texto.classList.remove('hidden');
        });

        document.querySelectorAll('nav a').forEach(link => {
            link.classList.remove('justify-center');
        });

        if (infoUsuario) {
            infoUsuario.classList.remove('hidden');
        }

        if (logoutSidebar) {
            logoutSidebar.classList.add('border-l', 'pl-2');
        }

        const iconoFlecha = document.getElementById('icono-flecha');

        if (iconoFlecha) {
            iconoFlecha.classList.remove('rotate-180');
        }

        colapsado = false;

        if (guardar) {
            localStorage.setItem('sidebarColapsado', 'false');
        }

        if (logoGrande) {
            logoGrande.classList.remove('opacity-0', 'scale-75');
            logoGrande.classList.add('opacity-100', 'scale-100');
        }

        if (logoPequeno) {
            logoPequeno.classList.remove('opacity-100', 'scale-100');
            logoPequeno.classList.add('opacity-0', 'scale-75');
        }

        if (perfilSidebar) {
            perfilSidebar.classList.remove(
                'flex-col',
                'justify-center',
                'gap-2'
            );

            perfilSidebar.classList.add(
                'flex-row',
                'justify-between'
            );
        }
    }

    if (toggleCollapse) {
        toggleCollapse.addEventListener('click', () => {

            if (window.innerWidth < 768) {
                return;
            }

            if (colapsado) {
                expandirSidebar(true);
            } else {
                colapsarSidebar(true);
            }
        });

    }

    function manejarResize() {

        if (window.innerWidth < 768) {

            aside.classList.remove('w-20');
            aside.classList.add('w-64');

            cerrarSidebar();

        } else {
            aside.classList.remove('-translate-x-full');

            if (overlay) {
                overlay.classList.add('hidden');
            }

            document.body.classList.remove('overflow-hidden');

            if (colapsado) {
                colapsarSidebar(false);
            } else {
                expandirSidebar(false);
            }
        }
    }

    // Desactivar temporalmente las transiciones
    aside.classList.add('sidebar-no-transition');

    manejarResize();

    requestAnimationFrame(() => {
        aside.classList.remove('sidebar-no-transition');
        aside.classList.add('sidebar-ready');
    });

    window.addEventListener('resize', manejarResize);
})();
</script>