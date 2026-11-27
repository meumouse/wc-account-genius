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
    mountPoint()?.setAttribute('data-ag-theme', value);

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

/** Apply the stored choice before the first render (no flash of the default scheme after it). */
export function applyStoredColorScheme(): void {
  if (choice.value && !isPreview) {
    mountPoint()?.setAttribute('data-ag-theme', choice.value);
  }
}
