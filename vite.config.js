import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true }),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            injectRegister: false,
            manifest: false, // manifest ditulis manual di public/manifest.webmanifest
            injectManifest: {
                globPatterns: ['**/*.{js,css,woff2}'],
                modifyURLPrefix: { 'assets/': '/build/assets/' }, // sw.js dilayani dari /sw.js (scope root)
                // halaman offline ikut di-precache (Blade, bukan berkas statis)
                additionalManifestEntries: [{ url: '/offline', revision: process.env.APP_VERSION ?? 'v1' }, { url: '/theme.js', revision: 'v1' }],
            },
        }),
    ],
    test: { include: ['resources/js/**/*.test.js'], environment: 'node' },
});
