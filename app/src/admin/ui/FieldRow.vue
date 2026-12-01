<script setup lang="ts">
import { computed, provide, useId } from 'vue';
import { fieldKey } from '@/shared/ui/form';

/**
 * Settings row of the MeuMouse admin design system: title and description on the left, the control
 * on the right (stacked on narrow screens). Gives the control the same field context as AgFormField
 * (label target, aria-describedby, invalid state), so every form control works inside it.
 */
const props = withDefaults(
  defineProps<{
    label: string;
    description?: string;
    error?: string;
    required?: boolean;
    /** Use a <fieldset>/<legend> (radio groups, checkbox lists). */
    group?: boolean;
    /** Control spans the full width below the text (lists, repeaters). */
    stacked?: boolean;
  }>(),
  { description: '', error: '', required: false, group: false, stacked: false },
);

const id = `ag-row-${useId()}`;
const descriptionId = `${id}-description`;
const errorId = `${id}-error`;

provide(fieldKey, {
  id,
  describedBy: computed(() => [props.description ? descriptionId : '', props.error ? errorId : ''].filter(Boolean).join(' ') || undefined),
  invalid: computed(() => !!props.error),
  required: computed(() => props.required),
});
</script>

<template>
  <component
    :is="group ? 'fieldset' : 'div'"
    :class="[
      'ag:grid ag:items-start ag:gap-4 ag:py-6 ag:first:pt-0 ag:last:pb-0',
      // Row a `field=` link pointed at (useSettingFocus): a halo for a moment.
      'ag:rounded-sm ag:transition-[background-color,box-shadow] ag:duration-500 ag:data-highlighted:bg-primary-50 ag:data-highlighted:ring-[0.75rem] ag:data-highlighted:ring-primary-50',
      stacked ? '' : 'ag:@3xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] ag:@3xl:gap-8',
    ]"
    data-ag-component="admin-field-row"
  >
    <div class="ag:min-w-0">
      <component :is="group ? 'legend' : 'label'" :for="group ? undefined : id" class="ag:text-[15px] ag:font-semibold ag:text-slate-800">
        {{ label }}<span v-if="required" class="ag:text-danger" aria-hidden="true"> *</span>
      </component>
      <p v-if="description" :id="descriptionId" class="ag:mt-1 ag:max-w-xl ag:text-[13px] ag:leading-5 ag:text-slate-500">{{ description }}</p>
    </div>

    <div class="ag:flex ag:min-w-0 ag:flex-col ag:gap-1.5" :class="stacked ? '' : 'ag:max-w-xl'">
      <slot :id="id" />
      <p v-if="error" :id="errorId" class="ag:text-xs ag:text-danger" role="alert">{{ error }}</p>
    </div>
  </component>
</template>
