import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    build: {
        target: 'safari15',
    },
    plugins: [
        laravel({
            input: ['resources/css/layout.css', 'resources/js/app.js', 'resources/js/guest.js'],
            refresh: true,
        }),
    ],
});
