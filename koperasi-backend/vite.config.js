import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import tailwindcss from '@tailwindcss/vite'
import Components from 'unplugin-vue-components/vite'

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),

        // ⭐ AUTO IMPORT COMPONENTS
        Components({
            dirs: ['resources/js/components'], // semua komponen auto import
            extensions: ['vue'],
            deep: true,
            dts: true,
        }),
    ],
})
