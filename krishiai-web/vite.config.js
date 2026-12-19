import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'
import { VitePWA } from 'vite-plugin-pwa'

export default defineConfig({
  plugins: [
    react(),
    tailwindcss(),
    VitePWA({
      registerType: 'autoUpdate',
      injectRegister: 'script-defer',
      devOptions: { enabled: true },
      manifest: {
        name: 'KrishiAI – AI Crop Doctor & Digital Haat',
        short_name: 'KrishiAI',
        description:
          'Free AI crop doctor and direct-connect marketplace for Bangladeshi farmers and rural artisans.',
        theme_color: '#166534',
        background_color: '#f6fbf4',
        display: 'standalone',
        orientation: 'portrait',
        start_url: '/',
        scope: '/',
        lang: 'bn',
        categories: ['agriculture', 'productivity', 'shopping'],
        icons: [
          { src: '/pwa-192x192.png', sizes: '192x192', type: 'image/png' },
          { src: '/pwa-512x512.png', sizes: '512x512', type: 'image/png' },
          {
            src: '/pwa-512x512.png',
            sizes: '512x512',
            type: 'image/png',
            purpose: 'maskable',
          },
        ],
      },
      workbox: {
        navigateFallback: '/index.html',
        // The application bundle is served from Cloudflare R2 (and cached at
        // runtime), so the service worker only precaches the local shell.
        globPatterns: ['**/*.{html,svg,png,ico,webmanifest}'],
        globIgnores: ['assets/**', 'espeak-ng-*.wasm'],
        importScripts: ['push-sw.js'],
        cleanupOutdatedCaches: true,
        runtimeCaching: [
          {
            urlPattern: ({ url }) =>
              url.origin === 'https://pub-0152d50aa44c49549b760d63469f3b99.r2.dev',
            handler: 'CacheFirst',
            options: {
              cacheName: 'krishiai-static-assets',
              cacheableResponse: { statuses: [0, 200] },
              expiration: {
                maxEntries: 40,
                maxAgeSeconds: 60 * 60 * 24 * 365,
              },
            },
          },
          {
            urlPattern: ({ url }) =>
              url.pathname === '/api/home' ||
              url.pathname.startsWith('/api/site-settings') ||
              url.pathname.startsWith('/api/listing-categories') ||
              url.pathname.startsWith('/api/locations') ||
              url.pathname.startsWith('/api/medicines'),
            handler: 'StaleWhileRevalidate',
            options: {
              cacheName: 'krishiai-referencedata',
              expiration: { maxEntries: 120, maxAgeSeconds: 60 * 60 * 24 },
            },
          },
        ],
      },
    }),
  ],
  build: {
    // One classic script can be loaded from R2 without CORS and the stylesheet
    // is inlined by the R2 publish step to remove a render-blocking request.
    cssCodeSplit: false,
    modulePreload: false,
    rollupOptions: {
      output: {
        format: 'iife',
        entryFileNames: 'assets/app-[hash].js',
        assetFileNames: 'assets/[name]-[hash][extname]',
      },
    },
  },
  server: {
    port: 5173,
  },
})
