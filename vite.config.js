import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // New public site + student area (layouts/site, layouts/learn).
                'resources/css/site.css',
                'resources/js/site.js',
            ],
            refresh: true,
        }),
        vue({
            template:{
                transformAssetUrls: {
                    base:null,
                    includeAbsolute:false,
                }
            }
        })
    ],
});
