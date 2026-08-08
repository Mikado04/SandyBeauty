import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    proxy: {
      // L'API Laravel tourne sur un autre port : sans proxy, chaque appel part
      // en requete cross-origin et se fait bloquer par le navigateur.
      // 127.0.0.1 et non localhost : sous Windows, localhost resout d'abord en
      // IPv6 alors que `php artisan serve` n'ecoute qu'en IPv4.
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
  build: {
    rollupOptions: {
      output: {
        // three pese plusieurs centaines de ko : l'isoler dans son propre
        // chunk evite qu'une page sans 3D le telecharge quand meme.
        // Rollup 4 n'accepte plus la forme objet, seulement la fonction.
        manualChunks(id) {
          if (id.includes('node_modules/three')) return 'three'
        },
      },
    },
  },
})
