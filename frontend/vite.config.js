import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig } from 'vite'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  build: {
    // The 3D scene is one large file, but it is loaded lazily after the page shows.
    chunkSizeWarningLimit: 1100,
  },
})
