<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import SchemaForm from '../schema/SchemaForm.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useModuleSettings } from '../composables/useModuleSettings';
import { __ } from '@/shared/i18n';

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

// Inside the admin shell the screen's sticky bar saves every module at once; elsewhere (an add-on
// mounting the card on its own screen) the card keeps its own buttons.
const { schema, values, errors, saving, dirty, save, discard, inShell } = useModuleSettings(
  () => props.module,
  () => props.excludeSections,
);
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
