import { defineStore } from 'pinia';
import type { BootPayload, CustomerUser, NavItem } from '../types';

/**
 * Customer panel state: the boot payload printed with the page.
 */
export const useSession = defineStore('ag-customer', {
  state: () => ({
    boot: window.accountGeniusCustomer?.boot as BootPayload,
    baseUrl: window.accountGeniusCustomer?.baseUrl ?? '/',
    mode: window.accountGeniusCustomer?.mode ?? 'classic',
    /** Values of the navigation counters, by counter source (loaded after the first render). */
    counts: {} as Record<string, number>,
  }),

  getters: {
    user: (state): CustomerUser | null => state.boot.user,
    navigation: (state): NavItem[] => state.boot.navigation,
    layout: (state) => state.boot.layout,
    settings: (state) => (module: string) => state.boot.modules[module] ?? {},
    isModuleActive: (state) => (module: string) => module in state.boot.modules,
  },

  actions: {
    /** Router path of an endpoint ("orders", "view-order" + 12…), following the WooCommerce slugs. */
    endpointPath(key: string, value: string | number = ''): string {
      const slug = this.boot.endpoints[key] ?? key;

      return `/${[slug, value].filter((part) => part !== '').join('/')}/`.replace(/\/+/g, '/');
    },

    /** Full URL of a router path (full page loads: server endpoints, reloads). */
    url(path: string): string {
      return `${this.baseUrl.replace(/\/$/, '')}${path}`;
    },

    setCounts(counts: Record<string, number>): void {
      this.counts = { ...this.counts, ...counts };
    },

    setUser(user: Partial<CustomerUser>): void {
      if (this.boot.user) {
        this.boot.user = { ...this.boot.user, ...user };
      }
    },
  },
});
