<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgRadioGroup from '@/shared/ui/AgRadioGroup.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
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
const router = useRouter();
const toasts = useToasts();
const values = ref<Record<string, string>>({});
const errors = ref<Record<string, string>>({});
const saving = ref(false);
const reloading = ref(false);
const address = ref<Address | null>(null);

const { loading, error, reload } = useResource(async () => apply(await customerApi.address(props.type)), [() => props.type]);

const title = computed(() => (props.type === 'billing' ? __('Billing address', 'wc-account-genius') : __('Shipping address', 'wc-account-genius')));
const visible = computed(() => (address.value?.fields ?? []).filter((field) => field.type !== 'hidden'));

/** Take the fields; values typed so far win over the saved ones for fields that still exist. */
function apply(next: Address): Address {
  const typed = values.value;

  address.value = next;
  values.value = Object.fromEntries(next.fields.map((field) => [field.key, typed[field.key] ?? field.value]));

  return next;
}

/** The country changes the fields (locale rules, states): rebuild them for the new country. */
async function onCountry(field: AddressField): Promise<void> {
  if (!field.reload) {
    return;
  }

  reloading.value = true;

  try {
    const next = await customerApi.address(props.type, values.value[field.key]);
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
  () => (values.value = {}),
);

async function save(): Promise<void> {
  saving.value = true;
  errors.value = {};

  try {
    await customerApi.saveAddress(props.type, values.value);
    toasts.success(__('Address changed successfully.', 'wc-account-genius'));
    router.push(session.endpointPath('edit-address'));
  } catch (reason) {
    if (reason instanceof ApiError) {
      errors.value = reason.fields;
    }

    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="address-form">
    <AgPageHeader :title="title" back @back="router.push(session.endpointPath('edit-address'))" />

    <ViewState :loading="loading" :error="error" :lines="6" @retry="reload">
      <AgCard>
        <form class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2" :aria-busy="reloading" @submit.prevent="save">
          <div v-for="field in visible" :key="field.key" :class="field.width === 'half' ? '' : 'ag:@2xl:col-span-2'">
            <AgCheckbox v-if="field.type === 'checkbox'" :model-value="values[field.key] === '1'" :label="field.label" @update:model-value="values[field.key] = $event ? '1' : ''" />
            <AgFormField v-else :label="field.label" :required="field.required" :error="errors[field.key]" :group="field.type === 'radio'">
              <AgSelect
                v-if="field.type === 'select'"
                v-model="values[field.key]"
                :options="field.options"
                :placeholder="field.placeholder || __('Select an option…', 'wc-account-genius')"
                :autocomplete="field.autocomplete || undefined"
                @change="onCountry(field)"
              />
              <AgRadioGroup v-else-if="field.type === 'radio'" v-model="values[field.key]" :options="field.options" inline />
              <AgTextarea v-else-if="field.type === 'textarea'" v-model="values[field.key]" :placeholder="field.placeholder || undefined" />
              <AgInput
                v-else
                v-model="values[field.key]"
                :type="field.type === 'email' || field.type === 'tel' || field.type === 'number' || field.type === 'date' ? field.type : 'text'"
                :placeholder="field.placeholder || undefined"
                :autocomplete="field.autocomplete || undefined"
              />
            </AgFormField>
          </div>
          <div class="ag:flex ag:justify-end ag:gap-2 ag:@2xl:col-span-2">
            <AgButton variant="ghost" :to="session.endpointPath('edit-address')">{{ __('Cancel', 'wc-account-genius') }}</AgButton>
            <AgButton type="submit" :loading="saving" :disabled="reloading">{{ __('Save address', 'wc-account-genius') }}</AgButton>
          </div>
        </form>
      </AgCard>
    </ViewState>
  </div>
</template>
