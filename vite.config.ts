import { defineConfig } from 'vite';

const resources = 'packages/tambored_sitepackage/Resources';
const componentStyles = ['comparison', 'documents', 'map', 'services', 'studio', 'tourism', 'traceability'];

export default defineConfig({
  base: './',
  publicDir: false,
  build: {
    outDir: `${resources}/Public/Dist`,
    emptyOutDir: true,
    copyPublicDir: false,
    sourcemap: true,
    manifest: 'manifest.json',
    modulePreload: false,
    rollupOptions: {
      input: {
        cauce: `${resources}/Private/Frontend/main.ts`,
        ...Object.fromEntries(componentStyles.map((name) => [name, `${resources}/Public/Css/${name}.css`])),
      },
      output: {
        entryFileNames: 'chunks/[name]-[hash].js',
        chunkFileNames: 'chunks/[name]-[hash].js',
        assetFileNames: ({ names }) => {
          if (names.some((name) => name.endsWith('.css'))) return '[name][extname]';
          if (names.some((name) => name.endsWith('.woff2'))) return 'fonts/[name][extname]';
          return 'assets/[name]-[hash][extname]';
        },
      },
    },
  },
});
