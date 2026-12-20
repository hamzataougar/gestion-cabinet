import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

// Servi derrière nginx : http://app.tabibpro.localhost (nginx → dashboard:5173).
// /api et /sanctum sont routés par nginx vers Laravel sur la même origine.
export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    allowedHosts: ['app.tabibpro.localhost', 'dashboard'],
    hmr: { host: 'app.tabibpro.localhost', clientPort: 80 },
  },
})
