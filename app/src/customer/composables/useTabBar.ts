import { computed, type Ref } from 'vue';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { useTypingFocus } from '@/shared/composables/useTypingFocus';
import { useSession } from '../stores/session';

/** Phones: the viewport, not the container (the tab bar is tied to the device). */
export const PHONE_QUERY = '(max-width: 767px)';

/** Tab bar height: 4rem, its 1px border and the home indicator. */
export const TAB_BAR_HEIGHT = 'calc(4rem + 1px + env(safe-area-inset-bottom))';

/** Floating tab bar (Classic): 4rem and its borders, 0.5rem from the bottom and 0.5rem above it. */
export const FLOATING_TAB_BAR_HEIGHT = 'calc(5rem + 2px + env(safe-area-inset-bottom))';

/**
 * The tab bar of phones (shell/AppTabBar) and its "More" sheet.
 *
 * - Canvas dashboard: layout option `canvas_mobile_nav` ("app" by default);
 * - Classic and the simple Canvas layout: `mobile_nav: bottom_bar`.
 *
 * `enabled`: the layout asks for it (signed in); `visible`: enabled and the screen is a phone.
 */
export function useTabBar() {
  const session = useSession();
  const phone = useMediaQuery(PHONE_QUERY);

  const dashboard = computed(() => session.mode === 'canvas' && session.layout.canvas_shell !== 'simple');
  const enabled = computed(() => {
    if (!session.user) {
      return false;
    }

    return dashboard.value ? session.layout.canvas_mobile_nav !== 'drawer' : session.layout.mobile_nav === 'bottom_bar';
  });
  const visible = computed(() => enabled.value && phone.value);

  return { enabled, visible, dashboard };
}

/**
 * Value of `--ag-bottom-bar` for what sticks to the bottom of the screen (AgActionBar): the tab bar's
 * height while it shows, 0 while a field has the keyboard (which hides the bar) or without the bar.
 *
 * @param shown Whether the tab bar shows.
 * @param height Its height (TAB_BAR_HEIGHT, FLOATING_TAB_BAR_HEIGHT).
 */
export function useBottomBarOffset(shown: Ref<boolean>, height = TAB_BAR_HEIGHT) {
  const typing = useTypingFocus();

  return computed(() => (shown.value && !typing.value ? height : '0px'));
}
