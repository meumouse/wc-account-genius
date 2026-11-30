import { onBeforeUnmount, ref, watch, type Ref, type WatchSource } from 'vue';

const STORAGE_KEY = 'account-genius:editor-fullscreen';

/** Utilities that turn the mount point into a layer over the whole wp-admin screen. */
const LAYER_CLASSES = ['ag:fixed', 'ag:inset-0', 'ag:z-[100000]', 'ag:m-0', 'ag:overflow-y-auto', 'ag:overscroll-contain', 'ag:bg-shell-50'];

function stored(): boolean {
  try {
    return window.localStorage.getItem(STORAGE_KEY) === '1';
  } catch {
    return false;
  }
}

// One state for the whole admin app: the editor toggles it, the shell lays itself out by it.
const enabled = ref(stored());

/**
 * Fullscreen mode of the wide editors (the appearance editor): the screen covers the WordPress admin
 * bar and menu, like the block editor's fullscreen mode. The choice is remembered in this browser.
 */
export function useFullscreen(): { enabled: Ref<boolean>; toggle: () => void } {
  return {
    enabled,
    toggle() {
      enabled.value = !enabled.value;

      try {
        window.localStorage.setItem(STORAGE_KEY, enabled.value ? '1' : '0');
      } catch {
        // Private windows and blocked storage: the mode still works for this visit.
      }
    },
  };
}

/**
 * Used by the shell: while `active` is true the mount point (#ag-admin) becomes a fixed layer above
 * wp-admin. The mount point itself takes the layer, not an inner element, so the portal (dialogs,
 * select lists, tooltips, toasts) stacks inside it, and the page behind stops scrolling.
 */
export function useFullscreenLayer(mount: HTMLElement | null, active: WatchSource<boolean>): void {
  const apply = (on: boolean): void => {
    LAYER_CLASSES.forEach((name) => mount?.classList.toggle(name, on));
    document.documentElement.style.overflow = on ? 'hidden' : '';
  };

  watch(active, apply, { immediate: true });
  onBeforeUnmount(() => apply(false));
}
