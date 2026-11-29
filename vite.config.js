import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/peta/main.js'],
            refresh: false,
        }),
    ],
    build: {
        chunkSizeWarningLimit: 900,
    },
});
