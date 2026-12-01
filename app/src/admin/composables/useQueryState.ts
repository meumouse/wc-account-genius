import { computed, onBeforeUnmount, shallowReactive, watch, type WritableComputedRef } from 'vue';
import { useRoute, useRouter, type LocationQueryRaw, type Router } from 'vue-router';

interface QueryWriter {
  /** Values written but not in the URL yet: read before the route, so v-model never lags. */
  pending: Map<string, string>;
  /** Patch of the next replace (keys set in the same tick go in one navigation). */
  patch: Map<string, string> | null;
  chain: Promise<unknown>;
}

const writers = new WeakMap<Router, QueryWriter>();

function writerOf(router: Router): QueryWriter {
  let writer = writers.get(router);

  if (!writer) {
    writer = { pending: shallowReactive(new Map()), patch: null, chain: Promise.resolve() };
    writers.set(router, writer);
  }

  return writer;
}

/**
 * Queue a change to the query of the current route. Writes of one tick go in a single `replace`
 * (selecting a component in the preview sets the panel and the component at once), and replaces run
 * one after the other, each on top of the URL the previous one left. An empty value removes the key.
 */
function writeQuery(router: Router, key: string, value: string): void {
  const writer = writerOf(router);

  writer.pending.set(key, value);

  if (writer.patch) {
    writer.patch.set(key, value);

    return;
  }

  const patch = new Map([[key, value]]);

  writer.patch = patch;

  queueMicrotask(() => {
    writer.patch = null;
    writer.chain = writer.chain
      .then(async () => {
        const current = router.currentRoute.value;
        const query: LocationQueryRaw = { ...current.query };
        let changed = false;

        for (const [name, next] of patch) {
          const before = current.query[name];

          if (next === '') {
            changed ||= before !== undefined;
            delete query[name];
          } else {
            changed ||= before !== next;
            query[name] = next;
          }
        }

        if (changed) {
          await router.replace({ path: current.path, query, hash: current.hash });
        }
      })
      .catch(() => undefined)
      .finally(() => {
        // Only the values this replace wrote: a later write of the same key keeps its own.
        for (const [name, next] of patch) {
          if (writer.pending.get(name) === next) {
            writer.pending.delete(name);
          }
        }
      });
  });
}

export interface QueryParamOptions<T extends string> {
  /** Value when the URL has none; writing it removes the key, so default states keep clean URLs. */
  default?: T;
  /** Accepted values: anything else in the URL reads as the default. */
  values?: readonly T[] | (() => readonly T[]);
}

/**
 * A query argument of the admin URL as a writable ref: the screen state it holds (an open dialog, the
 * panel of an editor) survives a reload and can be shared or linked to
 * (`admin.php?page=account-genius&tab=features&module=google_login`). Writes replace the history
 * entry, so Back still leaves the screen. Changing only the query never asks about unsaved drafts.
 */
export function useQueryParam<T extends string>(key: string, options: QueryParamOptions<T> & { default: T }): WritableComputedRef<T>;
export function useQueryParam<T extends string = string>(key: string, options?: QueryParamOptions<T>): WritableComputedRef<T | ''>;
export function useQueryParam<T extends string>(key: string, options: QueryParamOptions<T> = {}): WritableComputedRef<T | ''> {
  const route = useRoute();
  const router = useRouter();
  const writer = writerOf(router);
  const fallback: T | '' = options.default ?? '';

  const accepted = (value: string): value is T => {
    const values = typeof options.values === 'function' ? options.values() : options.values;

    return !values || values.includes(value as T);
  };

  return computed({
    get() {
      const raw = writer.pending.has(key) ? writer.pending.get(key) : route.query[key];
      const value = Array.isArray(raw) ? raw[0] : raw;

      return typeof value === 'string' && value !== '' && accepted(value) ? value : fallback;
    },
    set(value) {
      writeQuery(router, key, !value || value === fallback ? '' : value);
    },
  });
}

/**
 * Briefly mark an element (a settings row, a feature card) the URL pointed at: it scrolls into view
 * and shows `data-highlighted` for a moment.
 */
export function highlightElement(element: Element, focus = false): void {
  element.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  element.setAttribute('data-highlighted', '');
  window.setTimeout(() => element.removeAttribute('data-highlighted'), 2400);

  if (focus) {
    element.querySelector<HTMLElement>('input:not([type=hidden]), textarea, button, [role=combobox], [role=switch], [tabindex]:not([tabindex="-1"])')?.focus({ preventScroll: true });
  }
}

/**
 * Wait for an element to show up (screens and dialogs render after their data loads), up to a
 * timeout. Resolves null when it never does.
 */
export function waitForElement(root: ParentNode & Node, selector: string, timeout = 8000): Promise<Element | null> {
  const found = root.querySelector(selector);

  if (found) {
    return Promise.resolve(found);
  }

  return new Promise((resolve) => {
    const observer = new MutationObserver(() => {
      const element = root.querySelector(selector);

      if (element) {
        finish(element);
      }
    });
    const timer = window.setTimeout(() => finish(null), timeout);

    function finish(element: Element | null): void {
      observer.disconnect();
      window.clearTimeout(timer);
      resolve(element);
    }

    observer.observe(root, { childList: true, subtree: true });
  });
}

/**
 * `field=<key>` in the admin URL jumps to that setting once its row renders (in the screen or in the
 * open feature dialog): it scrolls into view, takes the focus and is highlighted for a moment.
 * Used by the shell, so every screen and dialog gets it.
 */
export function useSettingFocus(root: () => (ParentNode & Node) | null): void {
  const field = useQueryParam('field');
  let cancelled = false;

  onBeforeUnmount(() => (cancelled = true));

  watch(
    field,
    async (key) => {
      const container = root();

      if (!key || !container) {
        return;
      }

      const row = await waitForElement(container, `[data-ag-setting="${CSS.escape(key)}"]`);

      if (row && !cancelled && field.value === key) {
        // Let a dialog that just opened finish placing itself first.
        window.requestAnimationFrame(() => highlightElement(row, true));
      }
    },
    { immediate: true },
  );
}
