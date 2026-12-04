import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // carte.js et scanner.js ne sont chargés que sur les pages qui en ont besoin,
            // pour garder les autres pages légères sur les connexions lentes.
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/carte.js', 'resources/js/scanner.js'],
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
