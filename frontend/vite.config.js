import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import vuetify from 'vite-plugin-vuetify';
import AutoImport from 'unplugin-auto-import/vite';
import path from 'path';


const buildVersion = process.env.VITE_BUILD_VERSION || Date.now()


export default defineConfig({
    base: '/',
    plugins: [
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),

        AutoImport({
            imports: [
                'vue',
                {
                    '@/composables/usePaths': ['usePaths'],
                },
            ],
            dts: 'src/auto-imports.d.ts',
        }),

        // Tree-shake Vuetify: only the components/directives used in templates
        // are imported instead of the whole library in the entry chunk.
        vuetify({ autoImport: true }),
    ],

    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'src'),
        },
    },

    // build: {
    //     chunkSizeWarningLimit: 4000,
    //     minify: true,
    //     outDir: 'dist',
    // },
    build: {
        chunkSizeWarningLimit: 4000,
        minify: true,
        outDir: 'dist',
       // outDir: `public/build/${buildVersion}`,
        rollupOptions: {
            output: {
                entryFileNames: `assets/[name].${buildVersion}.[hash].js`,
                manualChunks(id) {
                    if (!id.includes('node_modules')) return undefined
                    if (id.includes('/vuetify/')) return 'vuetify'
                    if (
                        id.includes('/vue/') ||
                        id.includes('/@vue/') ||
                        id.includes('/vue-router/') ||
                        id.includes('/pinia/')
                    ) {
                        return 'vue-vendor'
                    }
                    // Leave other libraries in the route chunks that import them
                    // (Chart.js, CKEditor, etc. stay lazy).
                    return undefined
                },
            }
        }
    }
});