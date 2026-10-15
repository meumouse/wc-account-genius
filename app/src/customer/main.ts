import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import { createCustomerRouter } from './router';
import '@/styles/customer.css';

const config = window.accountGeniusCustomer;
const mount = document.getElementById('ag-customer');

// Never mount twice: a second copy of this module would take over the DOM of the running app.
if (config && mount && !mount.dataset.agMounted) {
  mount.dataset.agMounted = '1';
  mount.removeAttribute('aria-busy');
  mount.replaceChildren();
  createApp(App).use(createPinia()).use(createCustomerRouter(config.baseUrl)).mount(mount);
}
