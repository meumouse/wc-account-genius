import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import { createAdminRouter } from './router';
import '@/styles/admin.css';

const mount = document.getElementById('ag-admin');

// Never mount twice: a second copy of this module (e.g. the entry loaded under another URL) would
// take over the DOM of the running app and break every later update.
if (mount && !mount.dataset.agMounted) {
  mount.dataset.agMounted = '1';
  mount.removeAttribute('aria-busy');
  mount.replaceChildren();
  createApp(App).use(createPinia()).use(createAdminRouter()).mount(mount);
}
