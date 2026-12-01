import { nextTick, onBeforeUnmount, onMounted, watch, type WatchSource } from 'vue';
import { isPreview } from '../preview';
import { useColorScheme } from './useColorScheme';

/** A computed background that paints nothing ("transparent", any alpha of 0). */
function isTransparent(value: string): boolean {
  return value === '' || value === 'transparent' || /^rgba\(.*,\s*0\)$/.test(value);
}

/**
 * Canvas mode owns the document, so the browser bar on phones (Android Chrome, Safari) takes the color
 * of the panel's top edge: the element marked `data-ag-theme-color` (the top bar, the simple header),
 * else the layout's background. It follows the light/dark switch, the system scheme and the layout.
 *
 * @param enabled Whether the panel owns the document (Canvas mode).
 * @param source Extra source to follow (the layout in use).
 */
export function useThemeColor(enabled: () => boolean, source?: WatchSource): void {
  const { scheme } = useColorScheme();
  const system = window.matchMedia('(prefers-color-scheme: dark)');
  let meta: HTMLMetaElement | null = null;

  function color(): string | null {
    const root = document.getElementById('ag-customer');
    const candidates = [root?.querySelector('[data-ag-theme-color]'), root?.querySelector('[data-ag-layout]'), root];

    for (const element of candidates) {
      const value = element ? getComputedStyle(element).backgroundColor : '';

      if (!isTransparent(value)) {
        return value;
      }
    }

    return null;
  }

  function update(): void {
    if (isPreview || !enabled()) {
      return;
    }

    const value = color();

    if (!value) {
      return;
    }

    meta ??= document.head.querySelector<HTMLMetaElement>('meta[name="theme-color"]');

    if (!meta) {
      meta = document.createElement('meta');
      meta.name = 'theme-color';
      document.head.append(meta);
    }

    meta.content = value;
  }

  const later = () => void nextTick(update);

  onMounted(() => {
    later();
    system.addEventListener('change', later);
  });
  onBeforeUnmount(() => system.removeEventListener('change', later));

  watch(source ? [scheme, enabled, source] : [scheme, enabled], later);
}
