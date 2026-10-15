/// <reference types="vite/client" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue';

  const component: DefineComponent<object, object, unknown>;
  export default component;
}

/** Data printed by PHP next to the admin app (Admin\Assets). */
interface AccountGeniusAdminConfig {
  restUrl: string;
  nonce: string;
  adminUrl: string;
  version: string;
}

/** Data printed by PHP next to the customer panel (Frontend\Assets). */
interface AccountGeniusCustomerConfig {
  restUrl: string;
  nonce: string;
  /** Path of the My Account page, e.g. "/my-account/". */
  baseUrl: string;
  mode: 'canvas' | 'classic';
  version: string;
  user: { id: number; displayName: string } | null;
}

interface WpI18n {
  __: (text: string, domain?: string) => string;
  _n: (single: string, plural: string, number: number, domain?: string) => string;
  sprintf: (format: string, ...args: unknown[]) => string;
}

interface Window {
  accountGeniusAdmin?: AccountGeniusAdminConfig;
  accountGeniusCustomer?: AccountGeniusCustomerConfig;
  wp?: { i18n?: WpI18n };
}
