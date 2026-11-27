import { nextTick, onBeforeUnmount, watch, type Ref } from 'vue';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/** Overlays that lock the page scroll right now (nested overlays release it only when the last closes). */
let locks = 0;

/**
 * Focus handling of modal overlays (dialogs, drawers, the command palette): while `open` is true the
 * focus moves inside `container`, Tab cycles through its controls, Escape calls `onEscape`, the page
 * stops scrolling, and on close the focus returns to the element that opened the overlay.
 *
 * Bind the returned `onKeydown` to the overlay element.
 *
 * @param open Whether the overlay is open.
 * @param container Overlay element.
 * @param onEscape Called on Escape (usually: close).
 * @param initial Element to focus first (default: the first control after the close button).
 */
export function useFocusTrap(open: Ref<boolean>, container: Ref<HTMLElement | null>, onEscape: () => void, initial?: () => HTMLElement | null | undefined) {
  let previous: HTMLElement | null = null;
  let locked = false;

  function focusables(): HTMLElement[] {
    return [...(container.value?.querySelectorAll<HTMLElement>(FOCUSABLE) ?? [])].filter((element) => element.offsetParent !== null || element === document.activeElement);
  }

  function lock(value: boolean): void {
    if (value === locked) {
      return;
    }

    locked = value;
    locks += value ? 1 : -1;
    document.documentElement.style.overflow = locks > 0 ? 'hidden' : '';
  }

  function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
      event.stopPropagation();
      onEscape();

      return;
    }

    if (event.key !== 'Tab') {
      return;
    }

    const items = focusables();

    if (items.length === 0) {
      event.preventDefault();

      return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  watch(
    open,
    async (value) => {
      if (value) {
        previous = document.activeElement as HTMLElement | null;
        lock(true);
        await nextTick();

        const target = initial?.() ?? focusables()[1] ?? focusables()[0] ?? container.value;

        target?.focus();
      } else {
        lock(false);
        previous?.focus?.();
        previous = null;
      }
    },
    { immediate: true },
  );

  onBeforeUnmount(() => lock(false));

  return { onKeydown, focusables };
}
