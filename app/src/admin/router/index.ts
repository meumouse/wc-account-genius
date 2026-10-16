import { createRouter, createWebHashHistory, type RouteRecordRaw } from 'vue-router';
import { __ } from '@/shared/i18n';

/** Screens of the admin panel, in menu order. `wide` screens use the whole width (the appearance editor). */
export const screens: { name: string; path: string; icon: string; label: () => string; component: RouteRecordRaw['component']; wide?: boolean }[] = [
  { name: 'general', path: '/', icon: 'cog', label: () => __('General', 'wc-account-genius'), component: () => import('../pages/GeneralPage.vue') },
  { name: 'navigation', path: '/navigation', icon: 'menu', label: () => __('Navigation', 'wc-account-genius'), component: () => import('../pages/NavigationPage.vue') },
  { name: 'dashboard', path: '/dashboard', icon: 'grid', label: () => __('Dashboard', 'wc-account-genius'), component: () => import('../pages/DashboardPage.vue') },
  { name: 'appearance', path: '/appearance', icon: 'palette', label: () => __('Appearance', 'wc-account-genius'), component: () => import('../pages/AppearancePage.vue'), wide: true },
  { name: 'icons', path: '/icons', icon: 'image', label: () => __('Icons', 'wc-account-genius'), component: () => import('../pages/IconsPage.vue') },
  { name: 'license', path: '/license', icon: 'key', label: () => __('License', 'wc-account-genius'), component: () => import('../pages/LicensePage.vue') },
  { name: 'tools', path: '/tools', icon: 'refresh-cw', label: () => __('Tools', 'wc-account-genius'), component: () => import('../pages/ToolsPage.vue') },
];

/**
 * Admin routes live in the hash: the WordPress screen URL (admin.php?page=account-genius) stays fixed.
 */
export function createAdminRouter() {
  return createRouter({
    history: createWebHashHistory(),
    routes: [
      ...screens.map((screen) => ({ name: screen.name, path: screen.path, component: screen.component!, meta: { wide: screen.wide === true } })),
      // Internal component catalog: not in the menu, for visual review.
      { path: '/components', name: 'components', component: () => import('../pages/ComponentCatalogPage.vue') },
      { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
    scrollBehavior: () => ({ top: 0 }),
  });
}
