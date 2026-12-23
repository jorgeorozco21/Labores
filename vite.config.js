import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/Admin/analisis_de_datos.js',
                'resources/js/Admin/boton_modales.js',
                'resources/js/Admin/modal.js',
                'resources/js/Admin_Labores/buscador_instituciones.js',
                'resources/js/Admin_Labores/buscador_usuarios.js',
                'resources/js/Admin_Labores/crud_instituciones.js',
                'resources/js/Admin_Labores/crud_usuarios.js',
                'resources/js/Admin_Labores/modales.js'
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
