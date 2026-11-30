import { computed } from 'vue';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { useSession } from '../stores/session';

/** Phones: the viewport, not the container (the tab bar is tied to the device). */
export const PHONE_QUERY = '(max-width: 767px)';

/**
 * The Canvas dashboard as a phone app: a tab bar at the bottom and a "More" sheet replace the menu
 * button (layout option `canvas_mobile_nav`, "app" by default).
 *
 * - `enabled`: the layout asks for it (signed in, Canvas dashboard, "app");
 * - `visible`: enabled and the screen is a phone.
 */
export function useTabBar() {
  const session = useSession();
  const phone = useMediaQuery(PHONE_QUERY);

  const enabled = computed(
    () => Boolean(session.user) && session.mode === 'canvas' && session.layout.canvas_shell !== 'simple' && session.layout.canvas_mobile_nav !== 'drawer',
  );
  const visible = computed(() => enabled.value && phone.value);

  return { enabled, visible };
}
