import { createRouter, createWebHashHistory, type RouteRecordRaw } from 'vue-router';
import { __ } from '@/shared/i18n';

/** Screens of the admin panel, in tab order. `wide` screens use the whole width (the appearance editor). */
export const screens: {
  name: string;
  path: string;
  icon: string;
  label: () => string;
  description: () => string;
  component: RouteRecordRaw['component'];
  wide?: boolean;
}[] = [
  { name: 'general', path: '/', icon: 'cog', label: () => __('General', 'wc-account-genius'), description: () => __('Turn the customer panel on, choose how it renders and enable optional features.', 'wc-account-genius'), component: () => import('../pages/GeneralPage.vue') },
  { name: 'navigation', path: '/navigation', icon: 'menu', label: () => __('Navigation', 'wc-account-genius'), description: () => __('Choose, order and rename the tabs customers see in the My Account panel.', 'wc-account-genius'), component: () => import('../pages/NavigationPage.vue') },
  { name: 'dashboard', path: '/dashboard', icon: 'grid', label: () => __('Dashboard', 'wc-account-genius'), description: () => __('Pick the widgets shown on the customer dashboard.', 'wc-account-genius'), component: () => import('../pages/DashboardPage.vue') },
  { name: 'appearance', path: '/appearance', icon: 'palette', label: () => __('Appearance', 'wc-account-genius'), description: () => __('Style the customer panel with presets, colors and components, previewed live.', 'wc-account-genius'), component: () => import('../pages/AppearancePage.vue'), wide: true },
  { name: 'icons', path: '/icons', icon: 'image', label: () => __('Icons', 'wc-account-genius'), description: () => __('Upload your own SVG icons for tabs and widgets.', 'wc-account-genius'), component: () => import('../pages/IconsPage.vue') },
  { name: 'license', path: '/license', icon: 'key', label: () => __('License', 'wc-account-genius'), description: () => __('Activate your license to receive updates and earlier versions.', 'wc-account-genius'), component: () => import('../pages/LicensePage.vue') },
  { name: 'tools', path: '/tools', icon: 'refresh-cw', label: () => __('Tools', 'wc-account-genius'), description: () => __('Export, import or reset the settings and review the system status.', 'wc-account-genius'), component: () => import('../pages/ToolsPage.vue') },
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
