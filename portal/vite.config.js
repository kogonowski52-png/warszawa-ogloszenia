import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwind from '@tailwindcss/vite';

export default defineConfig({
  base: './',
  plugins: [
    laravel({ input: ['resources/css/portal.css', 'resources/css/admin.css', 'resources/js/portal.js'] }),
    tailwind(),
  ],
});
