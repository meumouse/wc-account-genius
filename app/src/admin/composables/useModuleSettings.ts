import { computed, provide, ref, watch, type ComputedRef, type Ref } from 'vue';
import { savedSecretsKey } from '../schema/secrets';
import { useScreenForm } from './useSettingsScreen';
import { ApiError } from '@/shared/api/client';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { ModuleSchema } from '../types';

export interface ModuleSettingsForm {
  schema: ComputedRef<ModuleSchema | null>;
  values: Ref<Record<string, unknown>>;
  errors: Ref<Record<string, string>>;
  saving: Ref<boolean>;
  dirty: ComputedRef<boolean>;
  /** Saves the draft; false on failure (the error toast is shown already). */
  save: (notify?: boolean) => Promise<boolean>;
  discard: () => void;
  /** Registered with the shell's save bar (false outside the shell: keep your own buttons). */
  inShell: boolean;
}

/**
 * Draft of a module's settings for the lifetime of the calling component: the values, the 422 field
 * errors, save and discard, registered with the screen's save bar. Also provides the saved secrets to
 * the SchemaForm below (secret fields show whether a value is stored).
 */
export function useModuleSettings(module: () => string, excludeSections: () => string[] = () => []): ModuleSettingsForm {
  const store = useAppStore();
  const toasts = useToasts();
  const values = ref<Record<string, unknown>>(store.values(module()));
  const errors = ref<Record<string, string>>({});
  const saving = ref(false);

  const schema = computed<ModuleSchema | null>(() => {
    const full = store.bootstrap?.schema[module()] ?? null;
    const excluded = excludeSections();

    if (!full || excluded.length === 0) {
      return full;
    }

    return {
      ...full,
      sections: full.sections.filter((section) => !excluded.includes(section.id)),
      fields: full.fields.filter((field) => !excluded.includes(field.section)),
    };
  });

  provide(savedSecretsKey, computed(() => store.bootstrap?.settings[module()]?.secrets ?? {}));

  const dirty = computed(() => JSON.stringify(values.value) !== JSON.stringify(store.values(module())));

  watch(
    () => store.bootstrap?.settings[module()],
    () => (values.value = store.values(module())),
  );

  function discard(): void {
    values.value = store.values(module());
    errors.value = {};
  }

  async function save(notify = true): Promise<boolean> {
    saving.value = true;
    errors.value = {};

    try {
      await store.saveSettings(module(), values.value);

      if (notify) {
        toasts.success(__('Settings saved.'));
      }

      return true;
    } catch (error) {
      if (error instanceof ApiError) {
        errors.value = error.fields;
      }

      toasts.error(error instanceof Error ? error.message : String(error));

      return false;
    } finally {
      saving.value = false;
    }
  }

  const inShell = useScreenForm({ dirty, save: () => save(false), discard });

  return { schema, values, errors, saving, dirty, save, discard, inShell };
}
