import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        // Tailwind CSS 4 подключается как плагин Vite.
        // Без него `@import 'tailwindcss'` в app.css не обрабатывается и стилей нет.
        tailwindcss(),
    ],
});
