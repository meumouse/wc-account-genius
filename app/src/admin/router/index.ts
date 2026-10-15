import { createRouter, createWebHashHistory } from 'vue-router';

/**
 * Admin routes live in the hash: the WordPress screen URL (admin.php?page=account-genius) stays fixed.
 */
export function createAdminRouter() {
  return createRouter({
    history: createWebHashHistory(),
    routes: [
      { path: '/', name: 'overview', component: () => import('../pages/OverviewPage.vue') },
      { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
  });
}
