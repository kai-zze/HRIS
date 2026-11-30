import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { bundleCodebase } from './scripts/bundle-codebase.js';

function codebaseSyncPlugin() {
    let debounceTimer;
    return {
        name: 'vite-plugin-codebase-sync',
        buildStart() {
            bundleCodebase();
        },
        handleHotUpdate() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                bundleCodebase();
            }, 600);
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css'],
            refresh: true,
            fonts: [
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                    display: 'swap', // Prevents FOIT
                }),
                bunny('JetBrains Mono', {
                    weights: [400, 500, 600],
                    optimizedFallbacks: false,
                    display: 'swap',
                }),
            ],
        }),
        tailwindcss(),
        codebaseSyncPlugin(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    build: {
        cssCodeSplit: true,
        minify: 'oxc',
    },
});
