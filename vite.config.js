import { defineConfig, loadEnv } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    return {
        plugins: [
            tailwindcss(),
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        server: {
            origin: env.VITE_ORIGIN || undefined,
            cors: env.VITE_CORS_ORIGIN
                ? {
                      origin: env.VITE_CORS_ORIGIN,
                      credentials: true,
                  }
                : undefined,
            hmr: env.VITE_HMR_HOST
                ? {
                      host: env.VITE_HMR_HOST,
                      protocol: env.VITE_HMR_PROTOCOL || 'wss',
                      clientPort: env.VITE_HMR_CLIENT_PORT
                          ? Number(env.VITE_HMR_CLIENT_PORT)
                          : undefined,
                  }
                : undefined,
        },
    };
});
