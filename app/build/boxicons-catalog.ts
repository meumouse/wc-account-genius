import { readFileSync, readdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import type { Plugin } from 'vite';

/**
 * Emits `icons/boxicons.json`: every @boxicons/vue icon as raw SVG data, keyed by kebab-case name.
 *
 * Components import the icons they use statically from @boxicons/vue (tree-shaken). Icons picked by
 * the merchant at runtime (navigation, widgets) can't be imported statically, and a lazy chunk per
 * icon would add ~2,200 files to the package. Instead:
 *   - the admin icon picker loads this catalog once (lazily);
 *   - PHP resolves the few icons the panel uses from it and inlines their SVG data in the boot
 *     payload, so the customer panel renders them without extra requests.
 *
 * Shape: { version, icons: { [name]: { basic?: [viewBox, svg], filled?: [...], brands?: [...] } } }
 */

type Pack = 'basic' | 'filled' | 'brands';
type IconData = Partial<Record<Pack, [string, string]>>;

const require = createRequire(import.meta.url);

/** "AArrowDown" → "a-arrow-down"; the "Icon" suffix (MapIcon, MathIcon…) only avoids JS name clashes. */
export function iconName(component: string): string {
  return component
    .replace(/Icon$/, '')
    .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
    .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
    .toLowerCase();
}

/** Parse the `paths` object literal of a generated icon module. */
export function parseIconModule(source: string): IconData {
  const icon: IconData = {};
  const pattern = /(basic|filled|brands):\s*\{\s*viewBox:\s*'([^']+)',\s*content:\s*`([^`]*)`\s*\}/g;

  for (const match of source.matchAll(pattern)) {
    icon[match[1] as Pack] = [match[2], match[3]];
  }

  return icon;
}

export function buildCatalog(): { version: string; icons: Record<string, IconData> } {
  // The package "exports" map hides package.json; its main entry sits in <root>/dist/cjs/.
  const packageRoot = join(dirname(require.resolve('@boxicons/vue')), '..', '..');
  const packageJson = join(packageRoot, 'package.json');
  const iconsDir = join(packageRoot, 'dist', 'esm', 'icons');
  const icons: Record<string, IconData> = {};

  for (const file of readdirSync(iconsDir).sort()) {
    if (!file.endsWith('.js') || file === 'index.js') {
      continue;
    }

    const data = parseIconModule(readFileSync(join(iconsDir, file), 'utf8'));

    if (Object.keys(data).length > 0) {
      icons[iconName(file.slice(0, -3))] = data;
    }
  }

  return { version: JSON.parse(readFileSync(packageJson, 'utf8')).version, icons };
}

export default function boxiconsCatalog(): Plugin {
  return {
    name: 'account-genius:boxicons-catalog',
    apply: 'build',
    generateBundle() {
      this.emitFile({ type: 'asset', fileName: 'icons/boxicons.json', source: JSON.stringify(buildCatalog()) });
    },
  };
}
