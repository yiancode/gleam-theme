import { defineConfig } from 'vite';
import { resolve } from 'node:path';

const root = resolve(__dirname, 'assets/src');
const outDir = resolve(__dirname, 'dist');

export default defineConfig(({ mode }) => ({
  root,
  // Relative URLs so fonts, icons and dynamic chunks resolve beside the
  // built files no matter which directory the theme is installed as.
  base: mode === 'development' ? '/' : './',
  build: {
    outDir,
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        app: resolve(root, 'js/app.ts'),
        admin: resolve(root, 'js/admin.ts'),
      },
    },
  },
  server: {
    host: '127.0.0.1',
    port: 5173,
    strictPort: true,
    cors: true,
  },
  resolve: {
    alias: {
      '@': root,
    },
  },
}));
