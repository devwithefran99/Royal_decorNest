import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  // In development the Laravel backend runs on :8000; the site talks to it as /api.
  // In production both live on the same domain, so no proxy is needed.
  server: {
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      '/storage': 'http://127.0.0.1:8000', // product photos
    },
  },
  build: {
    // The 3D scene is one large file, but it is loaded lazily after the page shows.
    chunkSizeWarningLimit: 1100,
  },
})
