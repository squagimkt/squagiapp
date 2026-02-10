import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import compression from 'vite-plugin-compression';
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
        wayfinder({
            formVariants: true,
        }),
        // Compressão Gzip para melhor compatibilidade
        compression({
            verbose: false,
            disable: false,
            threshold: 10240, // 10KB mínimo
            algorithm: 'gzip',
            ext: '.gz',
            deleteOriginFile: false,
            suppressErrors: true, // Suprimir avisos de compressão
        }),
        // Compressão Brotli para navegadores modernos (melhor taxa)
        compression({
            verbose: false,
            disable: false,
            threshold: 10240,
            algorithm: 'brotli',
            ext: '.br',
            deleteOriginFile: false,
            suppressErrors: true, // Suprimir avisos de compressão
        }),
    ],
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
