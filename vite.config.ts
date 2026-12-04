import { defineConfig } from 'vite';

export default defineConfig({
  publicDir: false,
  build: {
    outDir: 'packages/tambored_sitepackage/Resources/Public/Dist',
    emptyOutDir: true,
    copyPublicDir: false,
    sourcemap: true,
    cssCodeSplit: false,
    rollupOptions: {
      input: 'packages/tambored_sitepackage/Resources/Private/Frontend/main.ts',
      output: {
        format: 'iife',
        name: 'CauceApp',
        entryFileNames: 'cauce.js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.names.some((name) => name.endsWith('.css'))) {
            return 'cauce.css';
          }
          return 'assets/[name][extname]';
        },
      },
    },
  },
});
