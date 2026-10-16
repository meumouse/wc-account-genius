import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import type { AppearancePayload } from '@/shared/tokens';

// The admin API reads its config from window when imported.
vi.stubGlobal('window', { accountGeniusAdmin: { restUrl: '/wp-json/account-genius/v1/', nonce: '', adminUrl: '/wp-admin/', version: '3.0.0' } });

const { EXPORT_TYPE, useAppearanceStore } = await import('./appearance');

const payload = {
  groups: {},
  tokens: [],
  components: [],
  layout: [{ key: 'color_scheme', type: 'select', label: 'Scheme', default: 'light', options: { light: 'Light', dark: 'Dark' } }],
  presets: [{ id: 'soft', label: 'Soft', description: '', swatches: [], values: { tokens: { 'color.primary': '#7c3aed' }, tokens_dark: {}, components: { 'button.radius': '9999px' }, layout: { color_scheme: 'dark' } } }],
  css: { shadow: {}, font: {} },
  values: { preset: 'default', tokens: { 'color.text': '#111111' }, tokens_dark: {}, components: {}, layout: { color_scheme: 'light' } },
  variables: { light: {}, dark: {} },
  preview: { url: '', selector: '#ag-customer' },
} as unknown as AppearancePayload;

describe('appearance editor store', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
  });

  it('tracks changes, merges quick edits of one value and undoes them', () => {
    const store = useAppearanceStore();

    store.adopt(payload, true);
    expect(store.dirty).toBe(false);

    store.setToken('color.primary', '#000001');
    store.setToken('color.primary', '#000002');
    store.setToken('color.border', '#cccccc');

    expect(store.dirty).toBe(true);
    expect(store.past).toHaveLength(2);

    store.undo();
    expect(store.values?.tokens['color.border']).toBeUndefined();
    expect(store.values?.tokens['color.primary']).toBe('#000002');

    store.undo();
    expect(store.values?.tokens['color.primary']).toBeUndefined();
    expect(store.dirty).toBe(false);

    store.redo();
    expect(store.values?.tokens['color.primary']).toBe('#000002');
  });

  it('applies a preset as one step, replacing overrides and merging layout', () => {
    const store = useAppearanceStore();

    store.adopt(payload, true);
    store.applyPreset(payload.presets[0]);

    expect(store.values?.preset).toBe('soft');
    expect(store.values?.tokens).toEqual({ 'color.primary': '#7c3aed' });
    expect(store.values?.layout.color_scheme).toBe('dark');

    store.undo();
    expect(store.values?.tokens).toEqual({ 'color.text': '#111111' });
  });

  it('imports its own export and Tools exports, and refuses other files', () => {
    const store = useAppearanceStore();

    store.adopt(payload, true);
    store.setComponent('card.padding', '2rem');

    const exported = store.exportData('3.0.0');

    expect(exported.type).toBe(EXPORT_TYPE);

    store.resetToDefaults();
    expect(store.values?.components).toEqual({});
    expect(store.values?.layout.color_scheme).toBe('light');

    expect(store.importValues(exported)).toBe(true);
    expect(store.values?.components['card.padding']).toBe('2rem');

    expect(store.importValues({ appearance: { tokens: { 'color.primary': '#123456' } } })).toBe(true);
    expect(store.values?.tokens['color.primary']).toBe('#123456');

    expect(store.importValues({ settings: {} })).toBe(false);
  });
});
