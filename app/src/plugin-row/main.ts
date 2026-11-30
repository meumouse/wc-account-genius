import { install, type WpGlobals } from './update-check';

/**
 * Entry of the plugins list (Admin\Plugin_Row): the in-place "Check for updates" of the Account Genius
 * row. No Vue and no stylesheet: the answer reuses core's update row markup. `window.wp` is typed in
 * env.d.ts for the panels; here it holds core's api-fetch and a11y.
 */
install(document, (window as unknown as { wp?: WpGlobals }).wp);
