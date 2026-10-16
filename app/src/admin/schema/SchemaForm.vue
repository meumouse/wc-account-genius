<script setup lang="ts">
import { computed } from 'vue';
import FieldRenderer from './FieldRenderer.vue';
import { isVisible } from './conditions';
import type { ModuleSchema } from '../types';

const values = defineModel<Record<string, unknown>>({ required: true });

const props = withDefaults(defineProps<{ schema: ModuleSchema; errors?: Record<string, string>; sections?: boolean }>(), {
  errors: () => ({}),
  sections: true,
});

/** Fields grouped by section, in section order; fields of unknown sections go last. */
const groups = computed(() => {
  const known = props.schema.sections.map((section) => ({ ...section, fields: props.schema.fields.filter((field) => field.section === section.id) }));
  const ids = new Set(props.schema.sections.map((section) => section.id));
  const rest = props.schema.fields.filter((field) => !ids.has(field.section));

  return [...known, ...(rest.length ? [{ id: '_other', label: '', description: '', fields: rest }] : [])].filter((group) => group.fields.length > 0);
});
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-component="schema-form">
    <section v-for="group in groups" :key="group.id">
      <header v-if="sections && group.label && groups.length > 1" class="ag:border-b ag:border-border ag:pb-3">
        <h3 class="ag:text-sm ag:font-semibold ag:uppercase ag:tracking-wide ag:text-muted">{{ group.label }}</h3>
        <p v-if="group.description" class="ag:mt-1 ag:text-xs ag:text-muted">{{ group.description }}</p>
      </header>
      <div class="ag:divide-y ag:divide-border">
        <template v-for="field in group.fields" :key="field.key">
          <FieldRenderer v-if="isVisible(field, values)" v-model="values[field.key]" :field="field" :error="errors[field.key]" />
        </template>
      </div>
    </section>
  </div>
</template>
