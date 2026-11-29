import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/telethon_admin.scss',
                'resources/css/telethon_tele.scss',
                'resources/js/telethon_tele.js',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
    ],

    server: {
        port: 5173,
        strictPort: true,

        cors: true,

    },
});
