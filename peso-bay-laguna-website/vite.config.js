import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import fs from 'fs';
import path from 'path';

// Configuration - Change these when switching networks
const SERVER_IP = '192.168.100.192';
const SERVER_PORT = 5173;
const USE_HTTPS = false; // Set to true for HTTPS (requires SSL certificates)

// HTTPS configuration (if certificates exist)
const httpsConfig = USE_HTTPS && fs.existsSync('ssl/localhost.key') && fs.existsSync('ssl/localhost.crt') ? {
    key: fs.readFileSync('ssl/localhost.key'),
    cert: fs.readFileSync('ssl/localhost.crt'),
} : false;

export default defineConfig({
    plugins: [
        vue(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: SERVER_IP, // Use same IP as Laravel
        port: SERVER_PORT,
        https: httpsConfig,
        cors: {
            origin: [
                `http://${SERVER_IP}:8000`,
                `https://${SERVER_IP}:8000`,
                'http://localhost:8000',
                'https://localhost:8000',
            ],
            credentials: true,
        },
        hmr: {
            host: SERVER_IP,
            port: SERVER_PORT,
        },
    },
});
