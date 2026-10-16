import { defineStore } from 'pinia';
import { adminApi } from '../api';
import { iconKey, registerIconData } from '@/shared/icons/registry';
import type { Bootstrap, CustomIcon, LicenseSummary } from '../types';

/**
 * Admin panel state loaded from GET /admin/bootstrap.
 */
export const useAppStore = defineStore('ag-admin', {
  state: () => ({
    bootstrap: null as Bootstrap | null,
    loading: true,
    error: '',
  }),

  getters: {
    modules: (state) => state.bootstrap?.modules ?? [],
    license: (state) => state.bootstrap?.license ?? null,
    customIcons: (state) => state.bootstrap?.icons ?? [],
  },

  actions: {
    async load(): Promise<void> {
      this.loading = true;
      this.error = '';

      try {
        this.bootstrap = await adminApi.bootstrap();
        this.registerCustomIcons(this.bootstrap.icons);
      } catch (error) {
        this.error = error instanceof Error ? error.message : String(error);
      } finally {
        this.loading = false;
      }
    },

    values(module: string): Record<string, unknown> {
      return { ...(this.bootstrap?.settings[module]?.values ?? {}) };
    },

    async saveSettings(module: string, values: Record<string, unknown>): Promise<void> {
      const saved = await adminApi.saveSettings(module, values);

      if (this.bootstrap) {
        this.bootstrap.settings[module] = saved;
      }
    },

    async setModule(id: string, enabled: boolean): Promise<void> {
      const module = await adminApi.setModule(id, enabled);
      const index = this.modules.findIndex((item) => item.id === id);

      if (this.bootstrap && index !== -1) {
        this.bootstrap.modules[index] = module;
      }
    },

    setLicense(license: LicenseSummary): void {
      if (this.bootstrap) {
        this.bootstrap.license = license;
      }
    },

    setCustomIcons(icons: CustomIcon[]): void {
      if (this.bootstrap) {
        this.bootstrap.icons = icons;
      }

      this.registerCustomIcons(icons);
    },

    registerCustomIcons(icons: CustomIcon[]): void {
      registerIconData(Object.fromEntries(icons.map((icon) => [iconKey(icon.ref), icon.data])));
    },
  },
});
