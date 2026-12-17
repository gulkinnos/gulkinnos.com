import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

const resume = 'vendor/gulkinnos/resume/resources/assets';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/fomantic.css',
                'resources/js/fomantic.js',
                `${resume}/admin.css`,
                `${resume}/admin.js`,
                `${resume}/analytics.js`,
                `${resume}/public.css`,
                `${resume}/print.css`,
            ],
            refresh: ['resources/views/**', 'routes/**'],
        }),
    ],
    build: {
        assetsInlineLimit: 0,
    },
});
