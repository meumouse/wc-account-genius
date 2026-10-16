<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import SchemaForm from '../schema/SchemaForm.vue';
import { ApiError } from '@/shared/api/client';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';

const props = withDefaults(defineProps<{ module: string; title?: string; description?: string }>(), { title: '', description: '' });

const store = useAppStore();
const toasts = useToasts();
const values = ref<Record<string, unknown>>(store.values(props.module));
const errors = ref<Record<string, string>>({});
const saving = ref(false);

const schema = computed(() => store.bootstrap?.schema[props.module] ?? null);
const dirty = computed(() => JSON.stringify(values.value) !== JSON.stringify(store.values(props.module)));

watch(
  () => store.bootstrap?.settings[props.module],
  () => (values.value = store.values(props.module)),
);

async function save(): Promise<void> {
  saving.value = true;
  errors.value = {};

  try {
    await store.saveSettings(props.module, values.value);
    toasts.success(__('Settings saved.', 'wc-account-genius'));
  } catch (error) {
    if (error instanceof ApiError) {
      errors.value = error.fields;
    }

    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <AgCard v-if="schema" :title="title" :description="description">
    <SchemaForm v-model="values" :schema="schema" :errors="errors" />
    <template #footer>
      <span v-if="dirty" class="ag:mr-auto ag:text-xs ag:text-muted">{{ __('You have unsaved changes.', 'wc-account-genius') }}</span>
      <AgButton variant="ghost" :disabled="!dirty || saving" @click="values = store.values(module)">{{ __('Discard', 'wc-account-genius') }}</AgButton>
      <AgButton :disabled="!dirty" :loading="saving" @click="save">{{ __('Save changes', 'wc-account-genius') }}</AgButton>
    </template>
  </AgCard>
</template>
