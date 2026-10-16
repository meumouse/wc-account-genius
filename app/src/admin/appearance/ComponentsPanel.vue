<script setup lang="ts">
import { computed } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import TokenControl from './TokenControl.vue';
import { __, sprintf } from '@/shared/i18n';
import { literalValue, type ComponentProperty } from '@/shared/tokens';
import { useAppearanceStore } from '../stores/appearance';

/**
 * Component styles: the list of components, then the properties of the selected one. Properties
 * linked to a global token follow it until they get their own value.
 */
const store = useAppearanceStore();
const selected = defineModel<string>('selected', { required: true });

const component = computed(() => store.payload?.components.find((item) => item.id === selected.value));

const shadows = computed(() => {
  const token = store.payload?.tokens.find((item) => item.type === 'shadow');

  return token && !Array.isArray(token.options) ? token.options : {};
});

function overrides(id: string): number {
  return Object.keys(store.values?.components ?? {}).filter((key) => key.startsWith(`${id}.`)).length;
}

function references(property: ComponentProperty) {
  return (store.payload?.tokens ?? []).filter((token) => token.type === property.type);
}

const literal = (value: string) => literalValue(value, store.payload?.tokens ?? [], store.values?.tokens ?? {});

function resetComponent(): void {
  for (const property of component.value?.properties ?? []) {
    if (store.values?.components[`${selected.value}.${property.key}`] !== undefined) {
      store.setComponent(`${selected.value}.${property.key}`, null);
    }
  }
}
</script>

<template>
  <div v-if="store.values" class="ag:flex ag:flex-col ag:gap-3" data-ag-panel="components">
    <template v-if="!component">
      <p class="ag:text-xs ag:text-muted">{{ __('Pick a component, or turn on "Select in preview" and click it in the preview.', 'wc-account-genius') }}</p>
      <ul class="ag:flex ag:flex-col ag:gap-1">
        <li v-for="item in store.payload?.components ?? []" :key="item.id">
          <button
            type="button"
            class="ag:flex ag:w-full ag:items-center ag:justify-between ag:gap-2 ag:rounded-control ag:px-3 ag:py-2.5 ag:text-left ag:text-sm ag:text-text ag:hover:bg-surface-muted"
            @click="selected = item.id"
          >
            <span>{{ item.label }}</span>
            <span class="ag:flex ag:items-center ag:gap-2">
              <AgBadge v-if="overrides(item.id)" tone="info">{{ overrides(item.id) }}</AgBadge>
              <AgIcon icon="chevron-right" :size="16" class="ag:text-muted" />
            </span>
          </button>
        </li>
      </ul>
    </template>

    <template v-else>
      <div class="ag:flex ag:items-center ag:justify-between ag:gap-2">
        <AgButton variant="ghost" size="sm" icon="chevron-left" @click="selected = ''">{{ __('Components', 'wc-account-genius') }}</AgButton>
        <AgButton v-if="overrides(component.id)" variant="ghost" size="sm" icon="refresh-cw" @click="resetComponent">{{ __('Reset', 'wc-account-genius') }}</AgButton>
      </div>
      <div>
        <h3 class="ag:text-base ag:font-semibold ag:text-text">{{ component.label }}</h3>
        <p class="ag:text-xs ag:text-muted">{{ sprintf(__('%d properties, outlined in the preview.', 'wc-account-genius'), component.properties.length) }}</p>
      </div>
      <div class="ag:divide-y ag:divide-border">
        <TokenControl
          v-for="property in component.properties"
          :key="`${component.id}.${property.key}`"
          :label="property.label"
          :type="property.type"
          :value="store.values.components[`${component.id}.${property.key}`]"
          :default-value="property.default"
          :options="property.options"
          :references="references(property)"
          :literal="literal"
          :shadows="shadows"
          :error="store.fieldErrors[`components.${component.id}.${property.key}`]"
          @update="store.setComponent(`${component.id}.${property.key}`, $event)"
        />
      </div>
    </template>
  </div>
</template>
