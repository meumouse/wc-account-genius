import { nextTick, onBeforeUnmount, type Ref } from 'vue';
import { useRouter } from 'vue-router';

/**
 * Screens of the panel cross-fade into each other on phones (View Transitions API) instead of
 * swapping at once. The old screen is captured when the route resolves; the new one once it renders.
 * Browsers without the API, reduced motion and same-page changes (a query, a hash) switch at once.
 *
 * @param enabled Whether to cross-fade (a phone, signed in).
 */
export function useViewTransitions(enabled: Ref<boolean>): void {
  const router = useRouter();
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  let finish: (() => void) | null = null;

  const removeResolve = router.beforeResolve((to, from) => {
    if (!enabled.value || reduced.matches || to.path === from.path || typeof document.startViewTransition !== 'function') {
      return;
    }

    // The navigation goes on once the browser has captured the old screen.
    return new Promise<void>((resolve) => {
      const transition = document.startViewTransition(
        () =>
          new Promise<void>((done) => {
            finish = done;
            resolve();
          }),
      );

      // A capture the browser skips (hidden tab, another transition) must not hold the navigation.
      transition.ready.catch(() => resolve());
    });
  });

  // Done, failed or cancelled: the new screen (or the old one) is in the DOM after the next tick.
  const removeAfter = router.afterEach(async () => {
    const done = finish;

    finish = null;

    if (done) {
      await nextTick();
      done();
    }
  });

  onBeforeUnmount(() => {
    removeResolve();
    removeAfter();
    finish?.();
  });
}
