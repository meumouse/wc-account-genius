import type { IconPack, IconSvg } from '@/shared/icons/types';

/** The Boxicons catalog emitted by the build (build/boxicons-catalog.ts). */
export interface IconCatalog {
  version: string;
  icons: Record<string, Partial<Record<IconPack, IconSvg>>>;
}

let pending: Promise<IconCatalog> | null = null;

/**
 * Load the catalog once per page (1.7 MB, cached by the browser between visits).
 */
export function loadIconCatalog(): Promise<IconCatalog> {
  if (!pending) {
    const url = window.accountGeniusAdmin?.iconsCatalogUrl ?? '';

    pending = fetch(url, { credentials: 'same-origin' })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`Icon catalog: HTTP ${response.status}`);
        }

        return response.json() as Promise<IconCatalog>;
      })
      .catch((error) => {
        pending = null;
        throw error;
      });
  }

  return pending;
}

/** Icons matching a search, in a pack, limited to `limit` results. */
export function searchIcons(catalog: IconCatalog, query: string, pack: IconPack, limit = 240): { name: string; svg: IconSvg }[] {
  const terms = query.toLowerCase().trim().split(/\s+/).filter(Boolean);
  const results: { name: string; svg: IconSvg }[] = [];

  for (const [name, packs] of Object.entries(catalog.icons)) {
    const svg = packs[pack];

    if (!svg || !terms.every((term) => name.includes(term))) {
      continue;
    }

    results.push({ name, svg });

    if (results.length >= limit) {
      break;
    }
  }

  return results;
}
