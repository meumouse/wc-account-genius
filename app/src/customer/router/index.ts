import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import type { BootPayload } from '../types';

/**
 * The panel routes are the real My Account URLs, built from the WooCommerce endpoint slugs
 * (/my-account/orders/, /my-account/view-order/123/): WordPress resolves every endpoint to the account
 * page, so deep links, reloads and e-mail links keep working, and navigation inside the panel happens
 * without page loads. `meta.nav` names the navigation item a route belongs to.
 *
 * @param baseUrl Path of the My Account page, e.g. "/my-account/".
 * @param boot Boot payload.
 * @param preview Appearance preview: the guest screens are available next to the customer ones.
 */
export function createCustomerRouter(baseUrl: string, boot: BootPayload, preview = false) {
  const slug = (key: string) => boot.endpoints[key] ?? key;
  const routes: RouteRecordRaw[] = [];

  if (!boot.user) {
    routes.push(
      { path: `/${slug('lost-password')}/`, name: 'lost-password', component: () => import('../views/auth/LostPasswordView.vue') },
      { path: '/:path(.*)*', name: 'login', component: () => import('../views/auth/LoginView.vue') },
    );
  } else {
    routes.push(
      { path: '/', name: 'dashboard', component: () => import('../views/DashboardView.vue'), meta: { nav: 'dashboard' } },
      { path: `/${slug('orders')}/:page(\\d+)?/`, name: 'orders', component: () => import('../views/OrdersView.vue'), meta: { nav: 'orders' } },
      { path: `/${slug('view-order')}/:id(\\d+)/`, name: 'order', component: () => import('../views/OrderView.vue'), props: (route) => ({ id: Number(route.params.id) }), meta: { nav: 'orders' } },
      { path: `/${slug('downloads')}/`, name: 'downloads', component: () => import('../views/DownloadsView.vue'), meta: { nav: 'downloads' } },
      { path: `/${slug('edit-address')}/`, name: 'addresses', component: () => import('../views/AddressesView.vue'), meta: { nav: 'edit-address' } },
      { path: `/${slug('edit-address')}/:type(billing|shipping)/`, name: 'address', component: () => import('../views/AddressFormView.vue'), props: true, meta: { nav: 'edit-address' } },
      { path: `/${slug('payment-methods')}/`, name: 'payment-methods', component: () => import('../views/PaymentMethodsView.vue'), meta: { nav: 'payment-methods' } },
      { path: `/${slug('edit-account')}/`, name: 'account', component: () => import('../views/AccountView.vue'), meta: { nav: 'edit-account' } },
      { path: `/${slug('customer-logout')}/`, name: 'logout', component: () => import('../views/LogoutView.vue'), meta: { nav: 'customer-logout' } },
    );

    // WooCommerce Subscriptions (Subscriptions module).
    if ('subscriptions' in boot.modules) {
      routes.push(
        { path: `/${slug('subscriptions')}/`, name: 'subscriptions', component: () => import('../views/SubscriptionsView.vue'), meta: { nav: 'subscriptions' } },
        { path: `/${slug('view-subscription')}/:id(\\d+)/`, name: 'subscription', component: () => import('../views/SubscriptionView.vue'), props: (route) => ({ id: Number(route.params.id) }), meta: { nav: 'subscriptions' } },
      );
    }

    // Review requests (Reviews module).
    if ('reviews' in boot.modules) {
      routes.push({ path: `/${slug('reviews')}/`, name: 'reviews', component: () => import('../views/ReviewsView.vue'), meta: { nav: 'reviews' } });
    }

    // Screens add-ons describe in PHP (Ui\Screens): one generic view, the nodes come from the API.
    for (const screen of boot.ui?.screens ?? []) {
      routes.push({
        path: `/${slug(screen.endpoint)}/:value?/`,
        name: `screen-${screen.id}`,
        component: () => import('../views/ScreenView.vue'),
        props: (route) => ({ id: screen.id, value: String(route.params.value ?? '') }),
        meta: { nav: screen.endpoint },
      });
    }

    for (const item of boot.navigation) {
      if (item.renderer === 'vue' && !item.endpoint && item.path) {
        routes.push({ path: `/${item.path}/`, name: `tab-${item.id}`, component: () => import('../views/ContentView.vue'), props: { id: item.id }, meta: { nav: item.id } });
      }
    }

    if (preview) {
      routes.push(
        { path: `/${slug('lost-password')}/`, name: 'lost-password', component: () => import('../views/auth/LostPasswordView.vue') },
        { path: '/ag-preview-login/', name: 'login', component: () => import('../views/auth/LoginView.vue') },
      );
    }

    // Endpoints rendered by PHP (other plugins, "add payment method") and unknown paths.
    routes.push({ path: '/:path(.*)*', name: 'server', component: () => import('../views/ServerView.vue') });
  }

  return createRouter({
    history: createWebHistory(baseUrl),
    routes,
    scrollBehavior: (to, from, saved) => saved ?? (to.path === from.path ? undefined : { top: 0 }),
  });
}
