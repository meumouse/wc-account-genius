import { toAdminSearch } from './router/queryHistory';

/**
 * The wp-admin screen this app instance renders (Admin\Menu: settings, tools or license), and links
 * to the other Account Genius screens.
 */
export type AdminPage = 'settings' | 'tools' | 'license';

const config = window.accountGeniusAdmin;
const requested = document.getElementById('ag-admin')?.dataset.page || config?.page || 'settings';

export const currentPage: AdminPage = requested === 'tools' || requested === 'license' ? requested : 'settings';

export const pages: Record<string, { title: string; url: string }> = config?.pages ?? {};

/**
 * Admin URL of an Account Genius screen, with an optional route in the query string
 * (pageUrl('settings', '/features?module=google_login') → admin.php?page=account-genius&tab=features&module=google_login).
 */
export function pageUrl(id: AdminPage, route = ''): string {
  const url = pages[id]?.url ?? '';

  if (!url || !route) {
    return url;
  }

  const target = new URL(url, window.location.href);

  return `${target.origin}${target.pathname}${toAdminSearch(route, Object.fromEntries(target.searchParams))}`;
}
