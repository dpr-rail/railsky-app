import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/reporting/chart.js',
                'resources/css/filament/admin/theme.css',
                'resources/css/filament/super-admin/theme.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        // Vite/chokidar has no reason to watch PHP vendor packages — nothing there triggers a
        // rebuild, and on this project vendor/ alone is enough files to blow past the OS's
        // inotify watch limit (ENOSPC) on Linux.
        watch: {
            ignored: ['**/vendor/**'],
        },
    },
});
