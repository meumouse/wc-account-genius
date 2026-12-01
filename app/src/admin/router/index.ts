import { createRouter, type RouteRecordRaw } from 'vue-router';
import { __ } from '@/shared/i18n';
import { currentPage, pageUrl, type AdminPage } from '../screen';
import { createQueryHistory } from './queryHistory';

export interface AdminScreen {
  name: string;
  path: string;
  icon: string;
  label: () => string;
  /** Header description of a menu screen (Tools, License); the Settings sections share one. */
  description?: () => string;
  component: RouteRecordRaw['component'];
  /** Uses the whole width and lays out its own panels (the appearance editor). */
  wide?: boolean;
}

/** Sections of the Settings screen, in tab order. */
export const screens: AdminScreen[] = [
  { name: 'general', path: '/', icon: 'cog', label: () => __('General'), component: () => import('../pages/GeneralPage.vue') },
  { name: 'features', path: '/features', icon: 'extension', label: () => __('Features'), component: () => import('../pages/FeaturesPage.vue') },
  { name: 'navigation', path: '/navigation', icon: 'menu', label: () => __('Navigation'), component: () => import('../pages/NavigationPage.vue') },
  { name: 'dashboard', path: '/dashboard', icon: 'grid', label: () => __('Dashboard'), component: () => import('../pages/DashboardPage.vue') },
  { name: 'appearance', path: '/appearance', icon: 'palette', label: () => __('Appearance'), component: () => import('../pages/AppearancePage.vue'), wide: true },
  { name: 'icons', path: '/icons', icon: 'image', label: () => __('Icons'), component: () => import('../pages/IconsPage.vue') },
];

/** The Tools and License menu screens: one view each, no tabs. */
export const pageScreens: Record<Exclude<AdminPage, 'settings'>, AdminScreen> = {
  tools: { name: 'tools', path: '/', icon: 'refresh-cw', label: () => __('Tools'), description: () => __('Export, import or reset the settings and review the system status.'), component: () => import('../pages/ToolsPage.vue') },
  license: { name: 'license', path: '/', icon: 'key', label: () => __('License'), description: () => __('Updates and version downloads for Account Genius, delivered by MeuMouse.'), component: () => import('../pages/LicensePage.vue') },
};

/** Screens of the current menu page. */
export const pageRoutes: AdminScreen[] = currentPage === 'settings' ? screens : [pageScreens[currentPage]];

/**
 * Admin routes live in the query string of the wp-admin screen (`createQueryHistory()`): the route
 * `/features?module=google_login` is `admin.php?page=account-genius&tab=features&module=google_login`.
 * Tools and License used to be sections of the Settings screen; their old URLs open the new screens.
 */
export function createAdminRouter() {
  const routes: RouteRecordRaw[] = pageRoutes.map((screen) => ({ name: screen.name, path: screen.path, component: screen.component!, meta: { wide: screen.wide === true } }));

  if (currentPage === 'settings') {
    for (const page of ['tools', 'license'] as const) {
      routes.push({
        path: `/${page}`,
        redirect: () => {
          const url = pageUrl(page);

          if (url) {
            window.location.replace(url);
          }

          return '/';
        },
      });
    }

    // Internal component catalog: not in the tabs, for visual review.
    routes.push({ path: '/components', name: 'components', component: () => import('../pages/ComponentCatalogPage.vue') });
  }

  routes.push({ path: '/:pathMatch(.*)*', redirect: '/' });

  return createRouter({
    history: createQueryHistory(),
    routes,
    // A new screen starts at the top; a query change (a dialog, a panel of the same screen) keeps the scroll.
    scrollBehavior: (to, from, saved) => saved ?? (to.path === from.path ? false : { top: 0 }),
  });
}
