import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));

// Builds the workbench Inertia bundle into the Testbench skeleton's public
// directory, which is what `testbench serve` serves. Development only.
export default defineConfig({
    publicDir: false,
    plugins: [react()],
    define: {
        'process.env.NODE_ENV': JSON.stringify('production'),
    },
    build: {
        outDir: resolve(here, 'vendor/orchestra/testbench-core/laravel/public/inertia'),
        emptyOutDir: true,
        minify: 'esbuild',
        cssCodeSplit: false,
        lib: {
            entry: resolve(here, 'workbench/resources/js/app.jsx'),
            formats: ['es'],
            fileName: () => 'app.js',
            cssFileName: 'app',
        },
    },
});
