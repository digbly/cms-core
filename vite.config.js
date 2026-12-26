import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

// Builds the admin assets into public/, which is committed so host
// applications can publish them without a Node toolchain.
export default defineConfig({
    plugins: [tailwindcss()],
    publicDir: false,
    build: {
        outDir: 'public',
        emptyOutDir: true,
        rollupOptions: {
            input: 'resources/assets/js/admin.js',
            output: {
                entryFileNames: 'admin.js',
                assetFileNames: 'admin[extname]',
            },
        },
    },
});
