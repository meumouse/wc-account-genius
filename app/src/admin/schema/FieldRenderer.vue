<script setup lang="ts">
import { computed } from 'vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import { fieldComponent } from './registry';
import type { FieldDefinition } from '../types';

const model = defineModel<unknown>();

const props = withDefaults(defineProps<{ field: FieldDefinition; error?: string; layout?: 'row' | 'stacked' }>(), { error: '', layout: 'row' });

const component = computed(() => fieldComponent(props.field.type));
const groups = ['multiselect', 'repeater', 'object', 'list'];
</script>

<template>
  <!-- Wide screens: label and description on the left, control on the right. -->
  <div v-if="layout === 'row'" class="ag:grid ag:gap-3 ag:py-5 ag:@3xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] ag:@3xl:gap-8" data-ag-field="row">
    <div>
      <p class="ag:text-sm ag:font-medium ag:text-text">
        {{ field.label }}<span v-if="field.required" class="ag:text-danger" aria-hidden="true"> *</span>
      </p>
      <p v-if="field.description" class="ag:mt-1 ag:text-xs ag:text-muted">{{ field.description }}</p>
    </div>
    <AgFormField :error="error" :required="field.required" :group="groups.includes(field.type)">
      <component :is="component" v-model="model" :field="field" :label="field.label" />
    </AgFormField>
  </div>
  <AgFormField v-else :label="field.label" :hint="field.description" :error="error" :required="field.required" :group="groups.includes(field.type)">
    <component :is="component" v-model="model" :field="field" :label="field.label" />
  </AgFormField>
</template>
