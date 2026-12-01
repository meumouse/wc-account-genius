/// <reference types="vitest/config" />
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import boxiconsCatalog from './build/boxicons-catalog.ts';
import scopeCssGlobals from './build/scope-css-globals.ts';

const root = dirname(fileURLToPath(import.meta.url));

export default defineConfig({
  base: './',
  plugins: [vue(), tailwindcss(), boxiconsCatalog(), scopeCssGlobals()],
  resolve: {
    alias: {
      '@': resolve(root, 'src'),
    },
  },
  build: {
    outDir: resolve(root, 'dist'),
    emptyOutDir: true,
    // Outside a dot-folder: WordPress.org Plugin Check rejects hidden files.
    manifest: 'manifest.json',
    sourcemap: false,
    rollupOptions: {
      // Entries of one build: they share the chunks of src/shared (components, API client, i18n).
      // The site menu widget (site header, every page) is a third, tiny entry without Vue; the
      // "Check for updates" link of the plugins list (Admin\Plugin_Row) is a fourth; the
      // card vault's checkout entry (module card_vault) is a fifth.
      input: {
        admin: resolve(root, 'src/admin/main.ts'),
        customer: resolve(root, 'src/customer/main.ts'),
        'site-menu': resolve(root, 'src/site-menu/main.ts'),
        'plugin-row': resolve(root, 'src/plugin-row/main.ts'),
        // The card vault's "Fill with a saved card" on the WooCommerce checkout (module card_vault).
        checkout: resolve(root, 'src/checkout/main.ts'),
      },
      output: {
        // Hashed entries, enqueued without a "?ver=" query: lazy chunks import the entry by its bare URL,
        // and a query string would make the browser evaluate (and mount) a second copy of the app.
        entryFileNames: '[name]/app-[hash].js',
        // WordPress.org rejects unusual file names; keep chunk names to [A-Za-z0-9-].
        chunkFileNames: (chunk) => `chunks/${chunk.name.replace(/[^A-Za-z0-9-]+/g, '-')}-[hash].js`,
        assetFileNames: (asset) => {
          const name = asset.names?.[0] ?? 'asset';
          const base = name.replace(/\.[^.]+$/, '').replace(/[^A-Za-z0-9-]+/g, '-');

          return `${name.endsWith('.css') ? 'styles' : 'assets'}/${base}-[hash][extname]`;
        },
      },
    },
  },
  test: {
    include: ['src/**/*.test.ts', 'build/**/*.test.ts'],
  },
});
