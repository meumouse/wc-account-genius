import { createRouter, createWebHashHistory } from 'vue-router';

/**
 * Admin routes live in the hash: the WordPress screen URL (admin.php?page=account-genius) stays fixed.
 */
export function createAdminRouter() {
  return createRouter({
    history: createWebHashHistory(),
    routes: [
      { path: '/', name: 'overview', component: () => import('../pages/OverviewPage.vue') },
      // Internal component catalog: not in the menu, for visual review.
      { path: '/components', name: 'components', component: () => import('../pages/ComponentCatalogPage.vue') },
      { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
  });
}
