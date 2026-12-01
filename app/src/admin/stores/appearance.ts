import { defineStore } from 'pinia';
import { adminApi } from '../api';
import { ApiError } from '@/shared/api/client';
import type { AppearancePayload, AppearanceValues, Preset } from '@/shared/tokens';

/** Undo steps kept. */
const HISTORY_LIMIT = 100;

/** Changes to the same value within this window are one undo step (dragging a color, typing). */
const MERGE_WINDOW = 1000;

/** The shape exchanged with the editor file format and the export. */
export const EXPORT_TYPE = 'account-genius-appearance';

function clone(values: AppearanceValues): AppearanceValues {
  return JSON.parse(JSON.stringify(values)) as AppearanceValues;
}

/** Comparable JSON of values (sorted map keys). */
function fingerprint(values: AppearanceValues | null): string {
  if (!values) {
    return '';
  }

  const sorted = (map: Record<string, unknown>) => Object.fromEntries(Object.entries(map).sort(([a], [b]) => a.localeCompare(b)));

  return JSON.stringify({
    preset: values.preset,
    tokens: sorted(values.tokens),
    tokens_dark: sorted(values.tokens_dark),
    components: sorted(values.components),
    layout: sorted(values.layout),
  });
}

/**
 * Appearance editor state: the schemas, a working copy of the values (edited live, saved on demand)
 * and the undo/redo stacks.
 */
export const useAppearanceStore = defineStore('ag-appearance', {
  state: () => ({
    payload: null as AppearancePayload | null,
    values: null as AppearanceValues | null,
    saved: '',
    past: [] as string[],
    future: [] as string[],
    lastKey: '',
    lastTime: 0,
    loading: false,
    saving: false,
    error: '',
    fieldErrors: {} as Record<string, string>,
  }),

  getters: {
    dirty: (state): boolean => state.values !== null && fingerprint(state.values) !== state.saved,
    canUndo: (state): boolean => state.past.length > 0,
    canRedo: (state): boolean => state.future.length > 0,
    preset: (state): Preset | undefined => state.payload?.presets.find((item) => item.id === state.values?.preset),
  },

  actions: {
    async load(): Promise<void> {
      this.loading = true;
      this.error = '';

      try {
        this.adopt(await adminApi.appearance(), true);
      } catch (error) {
        this.error = error instanceof Error ? error.message : String(error);
      } finally {
        this.loading = false;
      }
    },

    /** Take a payload from the server as the saved state. */
    adopt(payload: AppearancePayload, resetHistory: boolean): void {
      this.payload = payload;
      this.values = clone({
        preset: payload.values.preset,
        tokens: { ...payload.values.tokens },
        tokens_dark: { ...payload.values.tokens_dark },
        components: { ...payload.values.components },
        layout: { ...payload.values.layout },
      });
      this.saved = fingerprint(this.values);
      this.fieldErrors = {};

      if (resetHistory) {
        this.past = [];
        this.future = [];
      }
    },

    /**
     * Apply a change as an undo step (merged with the previous step when it touches the same value
     * within the merge window).
     *
     * @param key Identity of the changed value.
     * @param mutate Change to apply.
     */
    change(key: string, mutate: (values: AppearanceValues) => void): void {
      if (!this.values) {
        return;
      }

      const now = Date.now();

      if (key !== this.lastKey || now - this.lastTime > MERGE_WINDOW) {
        this.past.push(JSON.stringify(this.values));

        if (this.past.length > HISTORY_LIMIT) {
          this.past.shift();
        }
      }

      this.future = [];
      this.lastKey = key;
      this.lastTime = now;
      mutate(this.values);
    },

    /** Set a global token (null: back to the default). */
    setToken(key: string, value: string | null, dark = false): void {
      this.change(`${dark ? 'dark' : 'token'}:${key}`, (values) => {
        const map = dark ? values.tokens_dark : values.tokens;

        if (value === null) {
          delete map[key];
        } else {
          map[key] = value;
        }

        delete this.fieldErrors[`${dark ? 'tokens_dark' : 'tokens'}.${key}`];
      });
    },

    /** Set a component property, keyed "component.property" (null: back to the default). */
    setComponent(key: string, value: string | null): void {
      this.change(`component:${key}`, (values) => {
        if (value === null) {
          delete values.components[key];
        } else {
          values.components[key] = value;
        }

        delete this.fieldErrors[`components.${key}`];
      });
    },

    setLayout(key: string, value: unknown): void {
      this.change(`layout:${key}`, (values) => {
        values.layout[key] = value;
      });
    },

    /** Replace the overrides with a preset's (its layout values are merged). */
    applyPreset(preset: Preset): void {
      this.lastKey = '';
      this.change(`preset:${preset.id}`, (values) => {
        values.preset = preset.id;
        values.tokens = { ...preset.values.tokens };
        values.tokens_dark = { ...preset.values.tokens_dark };
        values.components = { ...preset.values.components };
        values.layout = { ...values.layout, ...preset.values.layout };
      });
      this.lastKey = '';
    },

    /** Back to the defaults (layout included), as an undo step; saving makes it permanent. */
    resetToDefaults(): void {
      const layout = Object.fromEntries((this.payload?.layout ?? []).map((option) => [option.key, option.default]));

      this.lastKey = '';
      this.change('reset', (values) => {
        values.preset = 'default';
        values.tokens = {};
        values.tokens_dark = {};
        values.components = {};
        values.layout = layout;
      });
      this.lastKey = '';
    },

    /**
     * Load values from an export file (an appearance export or a full Tools export), as an undo step.
     *
     * @returns False when the data is not an appearance.
     */
    importValues(data: unknown): boolean {
      const source = data as Record<string, unknown> | null;
      const candidate = (source?.type === EXPORT_TYPE ? source.values : source?.appearance) as Partial<AppearanceValues> | undefined;

      if (!candidate || typeof candidate !== 'object' || !('tokens' in candidate || 'components' in candidate)) {
        return false;
      }

      const map = (value: unknown) => (value && typeof value === 'object' && !Array.isArray(value) ? { ...(value as Record<string, string>) } : {});

      this.lastKey = '';
      this.change('import', (values) => {
        values.preset = typeof candidate.preset === 'string' ? candidate.preset : 'default';
        values.tokens = map(candidate.tokens);
        values.tokens_dark = map(candidate.tokens_dark);
        values.components = map(candidate.components);
        values.layout = { ...values.layout, ...map(candidate.layout) };
      });
      this.lastKey = '';

      return true;
    },

    /** The export file of the working copy. */
    exportData(version: string): Record<string, unknown> {
      return { type: EXPORT_TYPE, version: 1, plugin: version, values: clone(this.values!) };
    },

    undo(): void {
      const previous = this.past.pop();

      if (previous && this.values) {
        this.future.push(JSON.stringify(this.values));
        this.values = JSON.parse(previous) as AppearanceValues;
        this.lastKey = '';
      }
    },

    redo(): void {
      const next = this.future.pop();

      if (next && this.values) {
        this.past.push(JSON.stringify(this.values));
        this.values = JSON.parse(next) as AppearanceValues;
        this.lastKey = '';
      }
    },

    /** Save the working copy. Validation errors land in fieldErrors ("tokens.color.primary"…). */
    async save(): Promise<void> {
      if (!this.values) {
        return;
      }

      this.saving = true;
      this.fieldErrors = {};

      try {
        this.adopt(await adminApi.saveAppearance(this.values), false);
        this.lastKey = '';
      } catch (error) {
        if (error instanceof ApiError) {
          this.fieldErrors = error.fields;
        }

        throw error;
      } finally {
        this.saving = false;
      }
    },

    /** Restore a saved version (saved on the server right away). */
    async restore(id: string): Promise<void> {
      const before = JSON.stringify(this.values);

      this.adopt(await adminApi.restoreAppearance(id), false);
      this.past.push(before);
      this.future = [];
      this.lastKey = '';
    },
  },
});
