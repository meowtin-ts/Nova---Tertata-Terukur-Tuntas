import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/nova-ui.css',
                'resources/js/nova-ui.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
