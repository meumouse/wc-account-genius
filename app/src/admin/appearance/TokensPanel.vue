<script setup lang="ts">
import { computed } from 'vue';
import TokenControl from './TokenControl.vue';
import { __ } from '@/shared/i18n';
import { literalValue, optionList, type TokenDefinition } from '@/shared/tokens';
import { useAppearanceStore } from '../stores/appearance';

/**
 * Global tokens by group. Colors have a light and a dark value; the scheme switch picks which one
 * is edited (and the preview follows it).
 */
const store = useAppearanceStore();
const scheme = defineModel<'light' | 'dark'>('scheme', { required: true });

const groups = computed(() =>
  Object.entries(store.payload?.groups ?? {})
    .map(([id, label]) => ({ id, label, tokens: (store.payload?.tokens ?? []).filter((token) => token.group === id) }))
    .filter((group) => group.tokens.length > 0),
);

const shadows = computed(() => {
  const token = store.payload?.tokens.find((item) => item.type === 'shadow');

  return Object.fromEntries((token ? optionList(token.options) : []).map((option) => [option.value, option.label]));
});

const isDark = (token: TokenDefinition) => scheme.value === 'dark' && token.dark !== null;

function literal(token: TokenDefinition) {
  return (value: string) => literalValue(value, store.payload?.tokens ?? [], isDark(token) ? (store.values?.tokens_dark ?? {}) : (store.values?.tokens ?? {}), isDark(token));
}
</script>

<template>
  <div v-if="store.values" class="ag:flex ag:flex-col ag:gap-5" data-ag-panel="tokens">
    <section v-for="group in groups" :key="group.id">
      <div class="ag:mb-1 ag:flex ag:items-center ag:justify-between ag:gap-2">
        <h3 class="ag:text-xs ag:font-semibold ag:tracking-wide ag:text-muted ag:uppercase">{{ group.label }}</h3>
        <div v-if="group.id === 'colors'" class="ag:flex ag:rounded-control ag:bg-surface-muted ag:p-0.5" role="group" :aria-label="__('Colors to edit', 'wc-account-genius')">
          <button
            v-for="option in [{ value: 'light', label: __('Light', 'wc-account-genius') }, { value: 'dark', label: __('Dark', 'wc-account-genius') }] as const"
            :key="option.value"
            type="button"
            :aria-pressed="scheme === option.value"
            :class="['ag:rounded-[calc(var(--ag-radius-control)-2px)] ag:px-2.5 ag:py-1 ag:text-xs ag:font-medium', scheme === option.value ? 'ag:bg-surface ag:text-text ag:shadow-sm' : 'ag:text-muted']"
            @click="scheme = option.value"
          >
            {{ option.label }}
          </button>
        </div>
      </div>
      <p v-if="group.id === 'colors' && scheme === 'dark'" class="ag:mb-1 ag:text-xs ag:text-muted">
        {{ __('Dark colors apply when the color scheme is Dark, or Follow the device on a device in dark mode.', 'wc-account-genius') }}
      </p>
      <div class="ag:divide-y ag:divide-border">
        <TokenControl
          v-for="token in group.tokens"
          :key="`${token.key}:${isDark(token)}`"
          :label="token.label"
          :type="token.type"
          :value="isDark(token) ? store.values.tokens_dark[token.key] : store.values.tokens[token.key]"
          :default-value="isDark(token) ? (token.dark ?? token.default) : token.default"
          :options="token.options"
          :literal="literal(token)"
          :shadows="shadows"
          :error="store.fieldErrors[`${isDark(token) ? 'tokens_dark' : 'tokens'}.${token.key}`]"
          @update="store.setToken(token.key, $event, isDark(token))"
        />
      </div>
    </section>
  </div>
</template>
