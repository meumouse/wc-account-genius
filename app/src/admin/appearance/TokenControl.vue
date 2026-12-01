<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AgColorPicker from '@/shared/ui/AgColorPicker.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgTooltip from '@/shared/ui/AgTooltip.vue';
import { isCommitEnter } from '@/shared/ui/form';
import { __ } from '@/shared/i18n';
import { optionList, referenceKey, type TokenDefinition, type TokenType } from '@/shared/tokens';

/**
 * Editor of one token or component property value. Component properties can point at a global
 * token ("{color.primary}", shown as "Linked to Primary") or hold their own value.
 */
const props = withDefaults(
  defineProps<{
    label: string;
    type: TokenType;
    /** Stored override, undefined when the default applies. */
    value?: string;
    /** Default value (a literal or a reference). */
    defaultValue: string;
    /** Select options (select and font types). */
    options?: Record<string, string> | [];
    /** Tokens the value may link to (empty: no linking). */
    references?: TokenDefinition[];
    /** The literal behind a value (references followed), for the swatch and unlinking. */
    literal: (value: string) => string;
    /** Labels of the shadow presets. */
    shadows?: Record<string, string>;
    error?: string;
  }>(),
  { value: undefined, options: () => [], references: () => [], shadows: () => ({}), error: '' },
);

const emit = defineEmits<{ update: [value: string | null] }>();

const current = computed(() => props.value ?? props.defaultValue);
const linked = computed(() => referenceKey(current.value));
const literal = computed(() => props.literal(current.value));
const localError = ref('');

const sourceOptions = computed(() => [
  { value: '', label: __('Custom value') },
  ...props.references.map((token) => ({ value: token.key, label: token.label })),
]);

const selectOptions = computed(() => {
  if (props.type === 'shadow') {
    return Object.keys(props.shadows).map((key) => ({ value: key, label: props.shadows[key] ?? key }));
  }

  const list = optionList(props.options);

  if (props.type === 'font' && !list.some((option) => option.value === literal.value) && literal.value !== '') {
    list.push({ value: literal.value, label: literal.value });
  }

  return list;
});

const LENGTH = /^(0|-?\d*\.?\d+(px|rem|em|%|ms|s|vh|vw))$/;
const COLOR = /^(transparent|#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})|rgba?\([^)]*\))$/i;

const draft = ref(literal.value);

watch(literal, (value) => (draft.value = value));

function setSource(key: string): void {
  emit('update', key ? `{${key}}` : literal.value);
}

function set(value: string): void {
  value = value.trim();
  localError.value = '';

  if (props.type === 'length' && !LENGTH.test(value)) {
    localError.value = __('Use a CSS length such as 8px, 0.5rem or 150ms.');

    return;
  }

  if (props.type === 'color' && !COLOR.test(value)) {
    localError.value = __('Use a hex color (#1f2937), rgb() or transparent.');

    return;
  }

  emit('update', value === props.defaultValue ? null : value);
}

function reset(): void {
  localError.value = '';
  emit('update', null);
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-1.5 ag:py-2.5" data-ag-control>
    <div class="ag:flex ag:min-h-7 ag:items-center ag:justify-between ag:gap-2">
      <span class="ag:flex ag:items-center ag:gap-1.5 ag:text-sm ag:text-text">
        <span v-if="type === 'color'" class="ag:size-3.5 ag:shrink-0 ag:rounded-full ag:border ag:border-border" :style="{ background: literal }" aria-hidden="true" />
        {{ label }}
        <AgTooltip v-if="value !== undefined" :text="__('Changed')" :describe="false">
          <span class="ag:size-1.5 ag:rounded-full ag:bg-primary"><span class="ag:sr-only">{{ __('Changed') }}</span></span>
        </AgTooltip>
      </span>
      <AgIconButton v-if="value !== undefined" icon="refresh-cw" size="sm" :label="__('Back to the default')" @click="reset" />
    </div>

    <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
      <div v-if="references.length" class="ag:w-full">
        <AgSelect :model-value="linked ?? ''" :options="sourceOptions" size="sm" :aria-label="__('Value source')" @update:model-value="setSource" />
      </div>

      <template v-if="!linked">
        <AgColorPicker v-if="type === 'color'" :model-value="literal" @update:model-value="set" />
        <AgSelect v-else-if="type === 'select' || type === 'shadow' || type === 'font'" :model-value="literal" :options="selectOptions" size="sm" class="ag:w-full" @update:model-value="set" />
        <div v-else class="ag:w-40">
          <AgInput v-model="draft" size="sm" @change="set(String(draft))" @keydown.enter="isCommitEnter($event) && set(String(draft))" />
        </div>
      </template>
    </div>

    <p v-if="localError || error" class="ag:text-xs ag:text-danger" role="alert">{{ localError || error }}</p>
  </div>
</template>
