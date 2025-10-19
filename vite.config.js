import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from "@tailwindcss/vite";
import fs from 'fs';

// baca SSL dari ENV (biar fleksibel)
const httpsConfig = process.env.SSL_KEY && process.env.SSL_CERT ? {
    key: fs.readFileSync(process.env.SSL_KEY),
    cert: fs.readFileSync(process.env.SSL_CERT),
} : false;

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        cors: true,
        host: process.env.APP_HOST || 'localhost',
        port: process.env.VITE_PORT || 5173,
        https: httpsConfig,
    },
});
