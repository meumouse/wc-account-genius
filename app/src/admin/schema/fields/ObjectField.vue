<script setup lang="ts">
import { computed, useId } from 'vue';
import FieldRenderer from '../FieldRenderer.vue';
import { isVisible } from '../conditions';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const id = `ag-object-${useId()}`;

/** Controls that need the whole width of a nested card (long labels, wide editors). */
const wide = ['toggle', 'textarea', 'repeater', 'list', 'multiselect', 'object'];

const value = computed<Record<string, unknown>>(() => (model.value && typeof model.value === 'object' && !Array.isArray(model.value) ? (model.value as Record<string, unknown>) : {}));

function update(key: string, next: unknown): void {
  model.value = { ...value.value, [key]: next };
}

/** Value of a nested object field. */
function nested(key: string): Record<string, unknown> {
  const child = value.value[key];

  return child && typeof child === 'object' && !Array.isArray(child) ? (child as Record<string, unknown>) : {};
}

function updateNested(key: string, childKey: string, next: unknown): void {
  update(key, { ...nested(key), [childKey]: next });
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-4">
    <template v-for="child in field.fields" :key="child.key">
      <template v-if="isVisible(child, value)">
        <!-- A nested object (one order status, for example) is its own card, so its fields don't run into the next one's. -->
        <div
          v-if="child.type === 'object'"
          role="group"
          :aria-labelledby="`${id}-${child.key}`"
          class="ag:@container ag:overflow-hidden ag:rounded-lg ag:border ag:border-slate-200 ag:bg-white"
          data-ag-field="object-card"
        >
          <div class="ag:border-b ag:border-slate-200 ag:bg-shell-50 ag:px-4 ag:py-3">
            <p :id="`${id}-${child.key}`" class="ag:text-sm ag:font-semibold ag:text-ink">{{ child.label }}</p>
            <p v-if="child.description" class="ag:mt-0.5 ag:text-xs ag:text-muted">{{ child.description }}</p>
          </div>
          <div class="ag:grid ag:gap-4 ag:p-4 ag:@md:grid-cols-2">
            <template v-for="grandchild in child.fields" :key="grandchild.key">
              <div v-if="isVisible(grandchild, nested(child.key))" :class="wide.includes(grandchild.type) ? 'ag:@md:col-span-2' : ''">
                <FieldRenderer
                  :model-value="nested(child.key)[grandchild.key]"
                  :field="grandchild"
                  layout="stacked"
                  @update:model-value="updateNested(child.key, grandchild.key, $event)"
                />
              </div>
            </template>
          </div>
        </div>
        <FieldRenderer v-else :model-value="value[child.key]" :field="child" layout="stacked" @update:model-value="update(child.key, $event)" />
      </template>
    </template>
  </div>
</template>
