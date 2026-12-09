import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Builds the portal bundle that the package ships in dist/ and publishes into
// the host application's public/vendor/sparko directory.
export default defineConfig({
    publicDir: false,
    plugins: [react()],
    define: {
        'process.env.NODE_ENV': JSON.stringify('production'),
    },
    build: {
        outDir: 'dist',
        emptyOutDir: true,
        minify: 'esbuild',
        cssCodeSplit: false,
        lib: {
            entry: 'resources/js/portal.jsx',
            formats: ['es'],
            fileName: () => 'portal.js',
            cssFileName: 'portal',
        },
    },
});
