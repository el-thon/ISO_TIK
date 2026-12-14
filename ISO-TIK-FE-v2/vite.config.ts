import { defineConfig, loadEnv } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import path from 'path'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')
  const proxyTarget = env.VITE_PROXY_TARGET || 'http://localhost:8080'

  return {
    plugins: [react(), tailwindcss()],
    resolve: {
      alias: {
        '@/pages/rooms': path.resolve(__dirname, 'src/pages/periode'),
        '@': path.resolve(__dirname, 'src'),
      },
    },
    server: {
      strictPort: true,
      watch: env.VITE_USE_POLLING === 'true' ? { usePolling: true } : undefined,
      // Proxy API requests to backend to avoid CORS in development
      proxy: {
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
          secure: false,
        },
      },
    },
  }
})
