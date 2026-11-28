<script setup lang="ts">
import { computed, provide, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import SchemaForm from '../schema/SchemaForm.vue';
import { savedSecretsKey } from '../schema/secrets';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { ApiError } from '@/shared/api/client';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';

const props = withDefaults(
  defineProps<{
    module: string;
    title?: string;
    description?: string;
    /** Sections another screen shows (the General `tools` section lives on the Tools screen). */
    excludeSections?: string[];
  }>(),
  { title: '', description: '', excludeSections: () => [] },
);

const store = useAppStore();
const toasts = useToasts();
const values = ref<Record<string, unknown>>(store.values(props.module));
const errors = ref<Record<string, string>>({});
const saving = ref(false);

const schema = computed(() => {
  const full = store.bootstrap?.schema[props.module] ?? null;

  if (!full || props.excludeSections.length === 0) {
    return full;
  }

  return {
    ...full,
    sections: full.sections.filter((section) => !props.excludeSections.includes(section.id)),
    fields: full.fields.filter((field) => !props.excludeSections.includes(field.section)),
  };
});
provide(savedSecretsKey, computed(() => store.bootstrap?.settings[props.module]?.secrets ?? {}));

const dirty = computed(() => JSON.stringify(values.value) !== JSON.stringify(store.values(props.module)));

watch(
  () => store.bootstrap?.settings[props.module],
  () => (values.value = store.values(props.module)),
);

function discard(): void {
  values.value = store.values(props.module);
  errors.value = {};
}

async function save(notify = true): Promise<boolean> {
  saving.value = true;
  errors.value = {};

  try {
    await store.saveSettings(props.module, values.value);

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

// Inside the admin shell the screen's sticky bar saves every module at once; elsewhere (an add-on
// mounting the card on its own screen) the card keeps its own buttons.
const inShell = useScreenForm({ dirty, save: () => save(false), discard });
</script>

<template>
  <SectionCard v-if="schema" :title="title" :description="description" :plain="inShell">
    <SchemaForm v-model="values" :schema="schema" :errors="errors" />
    <template v-if="!inShell" #footer>
      <span v-if="dirty" class="ag:mr-auto ag:text-xs ag:text-muted">{{ __('You have unsaved changes.') }}</span>
      <AgButton variant="ghost" :disabled="!dirty || saving" @click="discard">{{ __('Discard') }}</AgButton>
      <AgButton :disabled="!dirty" :loading="saving" @click="save()">{{ __('Save changes') }}</AgButton>
    </template>
  </SectionCard>
</template>
