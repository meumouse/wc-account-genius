/// <reference types="vite/client" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue';

  const component: DefineComponent<object, object, unknown>;
  export default component;
}

/** Data printed by PHP next to the admin app (Admin\Assets). */
interface AccountGeniusAdminConfig {
  restUrl: string;
  /** Root of the WordPress REST API (media uploads). */
  wpRestUrl?: string;
  nonce: string;
  adminUrl: string;
  version: string;
  /** URL of app/dist/icons/boxicons.json (icon picker). */
  iconsCatalogUrl?: string;
  /** Screen of the Account Genius menu this page renders (Admin\Menu). */
  page?: string;
  /** Title and URL of every screen of the menu, keyed by screen id. */
  pages?: Record<string, { title: string; url: string }>;
}

/** Data printed by PHP next to the customer panel (Frontend\Assets). */
interface AccountGeniusCustomerConfig {
  restUrl: string;
  nonce: string;
  /** Path of the My Account page, e.g. "/my-account/". */
  baseUrl: string;
  mode: 'canvas' | 'classic';
  version: string;
  /** The page carries HTML rendered by PHP for a third-party endpoint (#ag-server-content). */
  serverContent: boolean;
  boot: import('./customer/types').BootPayload;
  /** Appearance editor preview (Frontend\Preview): sample user and route answers. */
  preview?: { data: import('./customer/types').PreviewData };
}

interface WpI18n {
  __: (text: string, domain?: string) => string;
  _n: (single: string, plural: string, number: number, domain?: string) => string;
  sprintf: (format: string, ...args: unknown[]) => string;
}

/** The media library modal (`wp_enqueue_media()`), as far as the image pickers use it. */
interface WpMediaFrame {
  on: (event: string, callback: () => void) => void;
  open: () => void;
  state: () => { get: (key: 'selection') => { first: () => { toJSON: () => { id: number; url: string; sizes?: Record<string, { url: string }> } } | undefined } };
}

interface WpMedia {
  (options: { title?: string; button?: { text: string }; library?: { type?: string }; multiple?: boolean }): WpMediaFrame;
}

interface Window {
  accountGeniusAdmin?: AccountGeniusAdminConfig;
  accountGeniusCustomer?: AccountGeniusCustomerConfig;
  wp?: { i18n?: WpI18n; media?: WpMedia };
}
