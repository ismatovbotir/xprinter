import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/admin.css', 'resources/css/public.css', 'resources/js/app.js', 'resources/js/datasheet.js', 'resources/js/location-map.js', 'resources/js/compare.js', 'resources/js/offers-sort.js', 'resources/js/form-feedback.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
