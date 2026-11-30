<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AgActionBar from '@/shared/ui/AgActionBar.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgRadioGroup from '@/shared/ui/AgRadioGroup.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { ApiError } from '@/shared/api/client';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { Address, AddressField } from '../types';

const props = defineProps<{ type: 'billing' | 'shipping' }>();

const session = useSession();
const route = useRoute();
const router = useRouter();
const toasts = useToasts();
const values = ref<Record<string, string>>({});
const errors = ref<Record<string, string>>({});
const saving = ref(false);
const reloading = ref(false);
const address = ref<Address | null>(null);
const options = ref<Record<string, boolean>>({});
const form = ref<HTMLFormElement | null>(null);

/**
 * Where the form was opened from: the query of the page (e.g. `?subscription=123` from a
 * subscription's "Change address"), passed to the API so modules can act on it.
 */
const context = computed<Record<string, string>>(() =>
  Object.fromEntries(Object.entries(route.query).filter((entry): entry is [string, string] => typeof entry[1] === 'string')),
);

const { loading, error, reload } = useResource(async () => apply(await customerApi.address(props.type, '', context.value)), [() => props.type]);

const title = computed(() => (props.type === 'billing' ? __('Billing address') : __('Shipping address')));
const visible = computed(() => (address.value?.fields ?? []).filter((field) => field.type !== 'hidden'));

/** Take the fields; values typed so far win over the saved ones for fields that still exist. */
function apply(next: Address): Address {
  const typed = values.value;

  address.value = next;
  values.value = Object.fromEntries(next.fields.map((field) => [field.key, typed[field.key] ?? field.value]));
  options.value = Object.fromEntries((next.options ?? []).map((option) => [option.key, options.value[option.key] ?? option.default]));

  return next;
}

/** The country changes the fields (locale rules, states): rebuild them for the new country. */
async function onCountry(field: AddressField): Promise<void> {
  if (!field.reload) {
    return;
  }

  reloading.value = true;

  try {
    const next = await customerApi.address(props.type, values.value[field.key], context.value);
    const state = next.fields.find((item) => item.key.endsWith('_state'));

    // A state of the previous country is meaningless now.
    if (state && state.options.length && !state.options.some((option) => option.value === values.value[state.key])) {
      values.value[state.key] = '';
    }

    apply(next);
  } finally {
    reloading.value = false;
  }
}

watch(
  () => props.type,
  () => {
    values.value = {};
    options.value = {};
  },
);

/** Where the form leaves to (back, cancel, after saving): the page a module named, or the addresses. */
const backPath = computed(() => {
  const target = address.value?.return_to;

  return target ? session.endpointPath(target.endpoint, target.value) : session.endpointPath('edit-address');
});

async function save(): Promise<void> {
  saving.value = true;
  errors.value = {};

  try {
    address.value = await customerApi.saveAddress(props.type, values.value, context.value, options.value);

    toasts.success(__('Address changed successfully.'));
    router.push(backPath.value);
  } catch (reason) {
    if (reason instanceof ApiError) {
      errors.value = reason.fields;
      void focusFirstInvalid(form.value);
    }

    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="address-form">
    <AgPageHeader :title="title" back @back="router.push(backPath)" />

    <ViewState :loading="loading" :error="error" :lines="6" @retry="reload">
      <AgNotice v-if="address?.notice" tone="info" class="ag:mb-4">{{ address.notice }}</AgNotice>
      <AgCard>
        <form ref="form" class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2" :aria-busy="reloading" @submit.prevent="save">
          <div v-for="field in visible" :key="field.key" :class="field.width === 'half' ? '' : 'ag:@2xl:col-span-2'">
            <AgCheckbox v-if="field.type === 'checkbox'" :model-value="values[field.key] === '1'" :label="field.label" @update:model-value="values[field.key] = $event ? '1' : ''" />
            <AgFormField v-else :label="field.label" :required="field.required" :error="errors[field.key]" :group="field.type === 'radio'">
              <AgSelect
                v-if="field.type === 'select'"
                v-model="values[field.key]"
                :options="field.options"
                :placeholder="field.placeholder || __('Select an option…')"
                @change="onCountry(field)"
              />
              <AgRadioGroup v-else-if="field.type === 'radio'" v-model="values[field.key]" :options="field.options" inline />
              <AgTextarea v-else-if="field.type === 'textarea'" v-model="values[field.key]" :name="field.key" :placeholder="field.placeholder || undefined" />
              <AgInput
                v-else
                v-model="values[field.key]"
                :type="field.type === 'email' || field.type === 'tel' || field.type === 'number' || field.type === 'date' ? field.type : 'text'"
                :name="field.key"
                :placeholder="field.placeholder || undefined"
                :autocomplete="field.autocomplete || undefined"
              />
            </AgFormField>
          </div>
          <div v-for="option in address?.options ?? []" :key="option.key" class="ag:@2xl:col-span-2" data-ag-widget="address-option">
            <AgCheckbox v-model="options[option.key]" :label="option.label" />
          </div>
          <AgActionBar class="ag:@2xl:col-span-2">
            <AgButton variant="ghost" :to="backPath">{{ __('Cancel') }}</AgButton>
            <AgButton type="submit" :loading="saving" :disabled="reloading">{{ __('Save address') }}</AgButton>
          </AgActionBar>
        </form>
      </AgCard>
    </ViewState>
  </div>
</template>
