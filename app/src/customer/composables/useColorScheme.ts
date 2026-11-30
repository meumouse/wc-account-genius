import { computed, ref } from 'vue';
import { isPreview } from '../preview';
import { useSession } from '../stores/session';

export type ColorScheme = 'light' | 'dark' | 'auto';

const STORAGE_KEY = 'ag-color-scheme';
const choice = ref<ColorScheme | null>(read());

function read(): ColorScheme | null {
  try {
    const value = window.localStorage.getItem(STORAGE_KEY);

    return value === 'light' || value === 'dark' || value === 'auto' ? value : null;
  } catch {
    return null;
  }
}

function mountPoint(): HTMLElement | null {
  return document.getElementById('ag-customer');
}

/** The merchant's scheme as PHP printed it, read before the stored choice replaces it. */
const serverScheme = (mountPoint()?.getAttribute('data-ag-theme') as ColorScheme | null) ?? 'light';

/**
 * Show a scheme: on the mount point (the panel's tokens) and, in the Canvas document, on its
 * `<meta name="color-scheme">`, which themes the whole page (root scrollbars, the canvas behind the
 * panel). Classic pages have no such tag: their root element belongs to the theme.
 */
function apply(value: ColorScheme): void {
  mountPoint()?.setAttribute('data-ag-theme', value);

  const meta = document.querySelector<HTMLMetaElement>('meta[data-ag-color-scheme]');

  if (meta) {
    meta.content = value === 'auto' ? 'light dark' : value;
  }
}

// A choice made in another tab applies here too.
if (!isPreview) {
  window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY || event.key === null) {
      choice.value = read();
      apply(choice.value ?? serverScheme);
    }
  });
}

/**
 * Light / dark / automatic choice of the customer (top bar switch), remembered in this browser only.
 * The merchant's `color_scheme` is the default; the appearance preview drives the scheme itself, so
 * the stored choice is ignored there.
 */
export function useColorScheme() {
  const session = useSession();
  const scheme = computed<ColorScheme>(() => (!isPreview && choice.value) || (session.layout.color_scheme ?? 'light'));

  function set(value: ColorScheme): void {
    choice.value = value;
    apply(value);

    try {
      window.localStorage.setItem(STORAGE_KEY, value);
    } catch {
      // Private mode or blocked storage: the choice lasts for this page only.
    }
  }

  /** Light → dark → automatic → light. */
  function cycle(): void {
    set(scheme.value === 'light' ? 'dark' : scheme.value === 'dark' ? 'auto' : 'light');
  }

  return { scheme, set, cycle };
}

/**
 * Apply the stored choice before the first render (no flash of the default scheme after it). The
 * Canvas document's inline head script did the same for the page itself before the first paint.
 */
export function applyStoredColorScheme(): void {
  if (choice.value && !isPreview) {
    apply(choice.value);
  }
}
