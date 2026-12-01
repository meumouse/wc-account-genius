import { createApiClient } from '@/shared/api/client';
import type { AppearancePayload, AppearanceValues } from '@/shared/tokens';
import type { AppearanceVersion, Bootstrap, CustomIcon, ImportReport, LicenseSummary, ModuleInfo, ModuleSettings, StatusRow, Tab, TabsPayload, UpdateCheck, VersionRow } from './types';

const config = window.accountGeniusAdmin ?? { restUrl: '/wp-json/account-genius/v1/', nonce: '', adminUrl: '/wp-admin/', version: '' };

export const client = createApiClient(config);

/** One typed function per admin route of account-genius/v1. */
export const adminApi = {
  bootstrap: () => client.request<Bootstrap>('GET', 'admin/bootstrap'),

  saveSettings: (module: string, values: Record<string, unknown>) =>
    client.request<ModuleSettings>('PUT', `admin/settings/${module}`, values),

  setModule: (id: string, enabled: boolean) => client.request<ModuleInfo>('PUT', `admin/modules/${id}`, { enabled }),
  installPlugin: (key: string) => client.request<{ key: string; installed: boolean; activated: boolean }>('POST', 'admin/plugins/install', { key }),

  tabs: () => client.request<TabsPayload>('GET', 'admin/tabs'),
  saveTabs: (tabs: Tab[]) => client.request<TabsPayload>('PUT', 'admin/tabs', { tabs }),

  icons: () => client.request<CustomIcon[]>('GET', 'admin/icons'),
  createIconFromMarkup: (name: string, markup: string, monochrome: boolean) =>
    client.request<CustomIcon>('POST', 'admin/icons', { name, markup, monochrome }),
  deleteIcon: (id: number) => client.request<null>('DELETE', `admin/icons/${id}`),

  appearance: () => client.request<AppearancePayload>('GET', 'admin/appearance'),
  saveAppearance: (values: Partial<AppearanceValues>) => client.request<AppearancePayload>('PUT', 'admin/appearance', values),
  resetAppearance: () => client.request<AppearancePayload>('POST', 'admin/appearance/reset'),
  appearanceHistory: () => client.request<AppearanceVersion[]>('GET', 'admin/appearance/history'),
  restoreAppearance: (id: string) => client.request<AppearancePayload>('POST', `admin/appearance/history/${id}/restore`),

  license: () => client.request<LicenseSummary>('GET', 'admin/license'),
  activateLicense: (key: string) => client.request<LicenseSummary>('POST', 'admin/license/activate', { key }),
  deactivateLicense: () => client.request<LicenseSummary>('POST', 'admin/license/deactivate'),
  checkLicense: () => client.request<LicenseSummary>('POST', 'admin/license/check'),
  activateLegacyLicense: () => client.request<LicenseSummary>('POST', 'admin/license/legacy'),
  versions: (refresh = false) => client.request<VersionRow[]>('GET', `admin/license/versions${refresh ? '?refresh=1' : ''}`),
  rollback: (version: string) => client.request<{ version: string }>('POST', 'admin/license/rollback', { version }),
  checkUpdates: () => client.request<UpdateCheck>('POST', 'admin/updates/check'),

  exportSettings: () => client.request<Record<string, unknown>>('GET', 'admin/tools/export'),
  importSettings: (data: Record<string, unknown>) => client.request<ImportReport>('POST', 'admin/tools/import', data),
  reset: (scope: 'all' | 'settings' | 'modules' | 'tabs' | 'appearance') => client.request<null>('POST', 'admin/tools/reset', { scope }),
  status: () => client.request<StatusRow[]>('GET', 'admin/tools/status'),
};

/**
 * Upload an icon file (multipart): fetch directly, since the JSON client sends JSON bodies only.
 *
 * @param file SVG, PNG or WebP file.
 * @param name Display name.
 * @param monochrome Follow the text color (SVG only).
 */
export async function uploadIcon(file: File, name: string, monochrome: boolean): Promise<CustomIcon> {
  const body = new FormData();

  body.append('file', file);
  body.append('name', name);
  body.append('monochrome', monochrome ? '1' : '0');

  const response = await fetch(`${config.restUrl.replace(/\/?$/, '/')}admin/icons`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'X-WP-Nonce': config.nonce },
    body,
  });
  const data = await response.json().catch(() => null);

  if (!response.ok) {
    throw new Error(data?.message ?? 'Upload failed.');
  }

  return data as CustomIcon;
}
