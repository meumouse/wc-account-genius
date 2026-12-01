import { defineStore } from 'pinia';
import { adminApi } from '../api';
import { iconKey, registerIconData } from '@/shared/icons/registry';
import type { Bootstrap, CustomIcon, LicenseSummary, Tab } from '../types';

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

    /**
     * Install (when missing) and activate a plugin a module requires, then reload the modules and
     * their schemas: the plugin only loads on the next request. Settings already loaded keep their
     * drafts.
     */
    async installPlugin(key: string): Promise<{ installed: boolean; activated: boolean }> {
      const result = await adminApi.installPlugin(key);
      const fresh = await adminApi.bootstrap();

      if (this.bootstrap) {
        this.bootstrap.modules = fresh.modules;
        this.bootstrap.schema = fresh.schema;
        this.bootstrap.settings = { ...fresh.settings, ...this.bootstrap.settings };
      } else {
        this.bootstrap = fresh;
      }

      return result;
    },

    setLicense(license: LicenseSummary): void {
      if (this.bootstrap) {
        this.bootstrap.license = license;
      }
    },

    /**
     * Keep the version 2 import notice in step with the saved tabs: the icons still to review are the
     * ones of the tabs that keep a `legacy_icon`.
     */
    syncUnmappedIcons(tabs: Tab[]): void {
      if (this.bootstrap?.migration) {
        this.bootstrap.migration.unmapped_icons = tabs.map((tab) => tab.legacy_icon ?? '').filter(Boolean);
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
