<script setup lang="ts">
import { computed } from 'vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import FieldRow from '../ui/FieldRow.vue';
import { fieldComponent } from './registry';
import type { FieldDefinition } from '../types';

const model = defineModel<unknown>();

const props = withDefaults(defineProps<{ field: FieldDefinition; error?: string; layout?: 'row' | 'stacked' }>(), { error: '', layout: 'row' });

const component = computed(() => fieldComponent(props.field.type));
const groups = ['multiselect', 'repeater', 'object', 'list'];
/** Wide controls that need the full row below their title. */
const stacked = ['repeater', 'list', 'object'];
</script>

<template>
  <!-- Admin settings row: title and description on the left, control on the right (wide screens). -->
  <FieldRow
    v-if="layout === 'row'"
    :label="field.label"
    :description="field.description"
    :error="error"
    :required="field.required"
    :group="groups.includes(field.type)"
    :stacked="stacked.includes(field.type)"
    data-ag-field="row"
    :data-ag-setting="field.key"
  >
    <component :is="component" v-model="model" :field="field" :label="field.label" />
  </FieldRow>
  <AgFormField v-else :data-ag-setting="field.key" :label="field.label" :hint="field.description" :error="error" :required="field.required" :group="groups.includes(field.type)">
    <component :is="component" v-model="model" :field="field" :label="field.label" />
  </AgFormField>
</template>
