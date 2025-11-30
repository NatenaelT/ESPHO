import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    port: 3000,
    strictPort: true,
    allowedHosts: ['espho-care.preview.emergentagent.com', '.emergentagent.com', 'localhost'],
    hmr: {
      clientPort: 443,
      host: 'espho-care.preview.emergentagent.com'
    }
  },
  define: {
    'process.env': process.env
  }
})