import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import path from 'node:path';

export default defineConfig({
  plugins: [
    laravel({ input: 'resources/js/app.tsx', ssr: 'resources/js/ssr.tsx', refresh: true }),
    react(),
  ],
  // 127.0.0.1 instead of [::1]: Chrome's CSP can't match IPv6 literal hosts.
  server: { host: '127.0.0.1', port: 5173, strictPort: true, hmr: { host: '127.0.0.1' } },
  resolve: { alias: { '@': path.resolve(__dirname, 'resources/js') } },
  build: { chunkSizeWarningLimit: 900 },
});
