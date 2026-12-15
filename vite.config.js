import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/nova-ui.css',
                'resources/js/nova-ui.js',
            ],
            refresh: true,
        }),
    ],
});
