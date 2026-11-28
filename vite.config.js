import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [tailwindcss()],
    publicDir: false,
    build: {
        outDir: 'public/css/compiled',
        rollupOptions: {
            input: 'resources/css/app.css',
            output: { assetFileNames: 'app[extname]' },
        },
    },
});
