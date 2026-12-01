import * as Vue from 'vue';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import { createCustomerRouter } from './router';
import { registerIconData } from '@/shared/icons/registry';
import { setupCustomerExtensions } from './extensions';
import { isPreview, setupPreview } from './preview';
import { useSession } from './stores/session';
import { applyStoredColorScheme } from './composables/useColorScheme';
import '@/styles/customer.css';

const config = window.accountGeniusCustomer;
const mount = document.getElementById('ag-customer');

// Never mount twice: a second copy of this module would take over the DOM of the running app.
if (config && mount && !mount.dataset.agMounted) {
  mount.dataset.agMounted = '1';
  mount.removeAttribute('aria-busy');
  mount.replaceChildren();

  registerIconData(config.boot.icons);
  applyStoredColorScheme();

  const router = createCustomerRouter(config.baseUrl, config.boot, isPreview);
  const pinia = createPinia();
  const app = createApp(App).use(pinia);
  const session = useSession(pinia);

  if (isPreview) {
    setupPreview(router, session);
  }

  // Add-on routes must exist before the router is installed: installing it resolves the current URL.
  setupCustomerExtensions(app, router, Vue, session);
  app.use(router).mount(mount);
}
