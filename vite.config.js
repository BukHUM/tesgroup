import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/portal.css',
                'resources/css/corporate.css',
                'resources/js/app.js',
                'resources/js/portal.js',
                'resources/js/corporate.js',
                'resources/js/pages/chart.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
