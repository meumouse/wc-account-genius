import { createApp } from 'vue';
import CheckoutApp from './CheckoutApp.vue';
import './types';
import '@/styles/customer.css';

/**
 * Checkout entry of the card vault (Modules\Card_Vault\Checkout_Integration): a small app at the end
 * of the page whose root is an `#ag-customer` element, so the panel's reset and tokens apply to its
 * dialogs. It mounts only when PHP printed its config and the page has no panel of its own.
 */
const config = window.accountGeniusCheckout;

if (config && !document.getElementById('ag-customer')) {
  const root = document.createElement('div');

  root.id = 'ag-customer';
  root.className = 'ag-root';
  root.dataset.agSurface = 'checkout';
  root.dataset.agTheme = 'light';
  document.body.append(root);

  createApp(CheckoutApp, { config }).mount(root);
}
