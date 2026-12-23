import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/orders-panel.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    alias: 'sans',
                    weights: [400, 500, 600],
                    preload: [{ weight: 400 }],
                    fallbacks: ['ui-sans-serif', 'system-ui', 'sans-serif'],
                }),
                bunny('Cormorant Garamond', {
                    alias: 'serif',
                    weights: [300, 400, 500],
                    styles: ['normal', 'italic'],
                    preload: [{ weight: 300 }, { weight: 400, style: 'italic' }],
                    fallbacks: ['Georgia', 'Times New Roman', 'serif'],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
