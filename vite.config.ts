import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            ssr: 'resources/js/ssr.ts',
            refresh: true,
        }),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        // Desabilitar wayfinder em produção devido a limitações de hospedagem
        process.env.NODE_ENV !== 'production' && wayfinder({
            formVariants: true,
        }),
    ],
    server: {
        host: '127.0.0.1',
        port: 5173,
        hmr: {
            host: 'localhost',
            port: 5173,
        },
    },
    build: {
        // Minificação agressiva em produção
        minify: 'terser',
        terserOptions: {
            compress: {
                drop_console: true, // Remove console.log em produção
                drop_debugger: true,
                pure_funcs: ['console.log', 'console.info'],
            },
            format: {
                comments: false,
            },
        },
        // Code splitting otimizado
        rollupOptions: {
            output: {
                manualChunks: {
                    'vendor': ['vue', '@inertiajs/vue3'],
                    'echarts': ['echarts', 'vue-echarts'],
                    'ui-utils': ['clsx', 'class-variance-authority', 'tailwind-merge'],
                },
            },
        },
        // Limitar tamanho de chunk
        chunkSizeWarningLimit: 1000,
        // Assets inlining
        assetsInlineLimit: 8192, // 8KB (padrão 4KB)
    },
});
