import { existsSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';
import { describe, expect, it } from 'vitest';

/**
 * JavaScript budget of the first screen: the customer entry and every chunk it imports statically,
 * gzipped. Lazy chunks (views, charts) load later and don't count. Runs against the last build
 * (`npm run build:app`); skipped when there is none.
 */
const BUDGET_KB = 150;

const dist = resolve(dirname(fileURLToPath(import.meta.url)), '../dist');
const manifestPath = resolve(dist, 'manifest.json');

interface Chunk {
  file: string;
  isEntry?: boolean;
  imports?: string[];
}

/** Gzipped size (KB) of an entry and its static imports. */
export function initialSize(manifest: Record<string, Chunk>, entry: string, read: (file: string) => Buffer): number {
  const seen = new Set<string>();
  let total = 0;

  const walk = (key: string) => {
    if (seen.has(key) || !manifest[key]) {
      return;
    }

    seen.add(key);
    total += gzipSync(read(manifest[key].file)).length;
    (manifest[key].imports ?? []).forEach(walk);
  };

  walk(entry);

  return total / 1024;
}

describe('bundle budget', () => {
  it.skipIf(!existsSync(manifestPath))(`keeps the first screen of the customer panel under ${BUDGET_KB} KB of gzipped JavaScript`, () => {
    const manifest = JSON.parse(readFileSync(manifestPath, 'utf8')) as Record<string, Chunk>;
    const entry = Object.keys(manifest).find((key) => manifest[key].isEntry && key.includes('customer'));

    expect(entry).toBeDefined();
    expect(initialSize(manifest, entry as string, (file) => readFileSync(resolve(dist, file)))).toBeLessThan(BUDGET_KB);
  });

  it.skipIf(!existsSync(manifestPath))('keeps the site menu widget (every page of the store) under 4 KB of gzipped JavaScript', () => {
    const manifest = JSON.parse(readFileSync(manifestPath, 'utf8')) as Record<string, Chunk>;
    const entry = Object.keys(manifest).find((key) => manifest[key].isEntry && key.includes('site-menu'));

    expect(entry).toBeDefined();
    expect(initialSize(manifest, entry as string, (file) => readFileSync(resolve(dist, file)))).toBeLessThan(4);
  });

  it.skipIf(!existsSync(manifestPath))('keeps the plugins list link (no Vue, no shared chunk) under 2 KB of gzipped JavaScript', () => {
    const manifest = JSON.parse(readFileSync(manifestPath, 'utf8')) as Record<string, Chunk>;
    const entry = Object.keys(manifest).find((key) => manifest[key].isEntry && key.includes('plugin-row'));

    expect(entry).toBeDefined();
    expect(initialSize(manifest, entry as string, (file) => readFileSync(resolve(dist, file)))).toBeLessThan(2);
  });

  it('counts shared chunks once', () => {
    const manifest: Record<string, Chunk> = {
      entry: { file: 'a', isEntry: true, imports: ['shared', 'other'] },
      other: { file: 'b', imports: ['shared'] },
      shared: { file: 'c' },
    };
    const reads: string[] = [];

    initialSize(manifest, 'entry', (file) => {
      reads.push(file);

      return Buffer.from('x');
    });

    expect(reads.sort()).toEqual(['a', 'b', 'c']);
  });
});
