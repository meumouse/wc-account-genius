<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { useNodeRequest } from './request';
import type { UiNode } from './types';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import type { IconRef } from '@/shared/icons/types';
import type { FieldErrors } from '@/shared/api/client';

/** A field of a form node (PHP `Ui::form()`). */
interface FormField {
  key: string;
  type?: 'text' | 'email' | 'number' | 'tel' | 'url' | 'password' | 'date' | 'textarea' | 'select' | 'checkbox' | 'toggle' | 'hidden';
  label?: string;
  hint?: string;
  placeholder?: string;
  required?: boolean;
  value?: string | number;
  checked?: boolean;
  options?: { value: string | number; label: string }[];
}

/**
 * A form described in PHP: its fields drawn with the panel's form controls, sent as the body of the
 * node's request action. A 422 answer (`data.fields`) shows each message under its field.
 */
const props = defineProps<{ node: UiNode }>();

const fields = computed(() => ((props.node.props?.fields as FormField[] | undefined) ?? []).filter((field) => field.key));
const values = reactive<Record<string, string | number | boolean>>({});
const errors = ref<FieldErrors>({});
const form = ref<HTMLFormElement | null>(null);
const { busy, send } = useNodeRequest();

watch(
  fields,
  (list) => {
    for (const field of list) {
      values[field.key] = field.type === 'checkbox' || field.type === 'toggle' ? Boolean(field.checked) : (field.value ?? '');
    }
  },
  { immediate: true },
);

const submitLabel = computed(() => String(props.node.props?.submit_label ?? ''));
const submitIcon = computed(() => props.node.props?.submit_icon as IconRef | undefined);
const twoColumns = computed(() => Number(props.node.props?.columns) === 2);

const asString = (key: string) => String(values[key] ?? '');

async function submit(): Promise<void> {
  const action = props.node.action;

  if (action?.type !== 'request') {
    return;
  }

  errors.value = {};

  const result = await send(action, { ...values });

  if (result) {
    errors.value = result;
    void focusFirstInvalid(form.value);
  }
}
</script>

<template>
  <form ref="form" class="ag:flex ag:flex-col ag:gap-5" novalidate data-ag-component="node-form" @submit.prevent="submit">
    <div :class="['ag:grid ag:grid-cols-1 ag:gap-5', twoColumns ? 'ag:@xl:grid-cols-2' : '']">
      <template v-for="field in fields" :key="field.key">
        <template v-if="field.type !== 'hidden'">
          <AgCheckbox v-if="field.type === 'checkbox'" v-model="values[field.key] as boolean" :label="field.label" :description="field.hint ?? errors[field.key]" />
          <AgFormField v-else :label="field.label" :hint="field.hint" :error="errors[field.key]" :required="field.required" :inline="field.type === 'toggle'">
            <AgSwitch v-if="field.type === 'toggle'" v-model="values[field.key] as boolean" />
            <AgTextarea v-else-if="field.type === 'textarea'" :model-value="asString(field.key)" :placeholder="field.placeholder" @update:model-value="values[field.key] = $event" />
            <AgSelect
              v-else-if="field.type === 'select'"
              :model-value="asString(field.key)"
              :options="(field.options ?? []).map((option) => ({ value: String(option.value), label: option.label }))"
              :placeholder="field.placeholder"
              @update:model-value="values[field.key] = $event"
            />
            <AgInput
              v-else
              :model-value="values[field.key] as string | number"
              :type="field.type ?? 'text'"
              :placeholder="field.placeholder"
              @update:model-value="values[field.key] = $event"
            />
          </AgFormField>
        </template>
      </template>
    </div>
    <div>
      <AgButton type="submit" :icon="submitIcon" :loading="busy" data-ag-action="node-form-submit">{{ submitLabel }}</AgButton>
    </div>
  </form>
</template>
