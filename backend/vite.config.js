import { defineConfig, searchForWorkspaceRoot } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import path from 'node:path';
import fs from 'node:fs';
import qaidaAudio from '../shared/qaida/build/vite-audio-plugin.mjs';

// The Qaida lesson player's lessons, engine and audio live in ../shared, shared with the mobile app.
const shared = path.resolve(__dirname, '../shared/qaida');

// In dev the stylesheet is served from the Vite origin, so root URLs in CSS (url('/art/...'), '/fonts/...') resolve there.
// Serve those files from public/ so the art and fonts appear in dev exactly as they do in the built site.
const types = { '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2', '.woff': 'font/woff', '.css': 'text/css' };
const publicAssets = () => ({
    name: 'lisan-public-assets',
    configureServer(server) {
        const root = path.resolve(__dirname, 'public');
        server.middlewares.use((req, res, next) => {
            const url = decodeURIComponent((req.url || '').split('?')[0]);
            const type = types[path.extname(url).toLowerCase()];
            const file = path.join(root, url);
            if (!type || !file.startsWith(root + path.sep) || url.startsWith('/build/') || !fs.existsSync(file)) return next();
            res.setHeader('Content-Type', type);
            res.setHeader('Access-Control-Allow-Origin', '*');
            fs.createReadStream(file).pipe(res);
        });
    },
});

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/lisan/theme.css', 'resources/js/qaida-player.ts'],
            refresh: true,
        }),
        tailwindcss(),
        qaidaAudio(),
        publicAssets(),
    ],
    resolve: {
        alias: { '@qaida': shared },
    },
    server: {
        fs: {
            allow: [searchForWorkspaceRoot(process.cwd()), shared],
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
