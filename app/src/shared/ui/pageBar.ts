import { reactive, type InjectionKey, type Ref } from 'vue';

/** What the page tells the shell's top bar. */
export interface PageBarState {
  /** Title of the page (its `AgPageHeader`), '' when the page has none (the dashboard). */
  title: string;
  /** "Back" of a deeper page (an order inside "Orders"), null on the screens of the navigation. */
  back: (() => void) | null;
  /** The page title scrolled under the top bar: the bar shows it instead. */
  scrolled: boolean;
  /** Which `AgPageHeader` wrote the state last (a leaving page must not clear the next one's). */
  owner: symbol | null;
}

export interface PageBar {
  state: PageBarState;
  /** The shell's top bar shows the title and "Back" (the phone app layout). */
  active: Ref<boolean>;
}

/**
 * Top bar of a phone app: the Canvas dashboard provides it on phones, and `AgPageHeader` hands it its
 * title and "Back" (and drops its own back button and breadcrumb), like a native navigation bar.
 */
export const pageBarKey: InjectionKey<PageBar> = Symbol('ag-page-bar');

export function createPageBar(active: Ref<boolean>): PageBar {
  return { state: reactive<PageBarState>({ title: '', back: null, scrolled: false, owner: null }), active };
}
