import { createRouter, createWebHistory } from 'vue-router';

/**
 * The panel routes are the real My Account URLs (/my-account/orders/, /my-account/view-order/123/):
 * WordPress still resolves every endpoint to the account page, so deep links, reloads and e-mail links
 * keep working, and navigation inside the panel happens without page loads.
 *
 * @param baseUrl Path of the My Account page, e.g. "/my-account/".
 */
export function createCustomerRouter(baseUrl: string) {
  return createRouter({
    history: createWebHistory(baseUrl),
    routes: [
      { path: '/', name: 'dashboard', component: () => import('../views/DashboardView.vue') },
      // Phase 0: every endpoint lands on a placeholder. Phase 5 maps the WooCommerce endpoints
      // (slugs from the boot payload) to their views and to the server renderer.
      { path: '/:endpoint/:value?', name: 'endpoint', component: () => import('../views/EndpointView.vue'), props: true },
    ],
    scrollBehavior: () => ({ top: 0 }),
  });
}
