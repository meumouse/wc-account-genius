/**
 * The wp-admin screen this app instance renders (Admin\Menu: settings, tools or license), and links
 * to the other Account Genius screens.
 */
export type AdminPage = 'settings' | 'tools' | 'license';

const config = window.accountGeniusAdmin;
const requested = document.getElementById('ag-admin')?.dataset.page || config?.page || 'settings';

export const currentPage: AdminPage = requested === 'tools' || requested === 'license' ? requested : 'settings';

export const pages: Record<string, { title: string; url: string }> = config?.pages ?? {};

/** Admin URL of an Account Genius screen, with an optional hash route (e.g. pageUrl('settings', '/icons')). */
export function pageUrl(id: AdminPage, route = ''): string {
  const url = pages[id]?.url ?? '';

  return url && route ? `${url}#${route}` : url;
}
