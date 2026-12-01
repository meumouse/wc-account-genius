<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import AgBadge from './AgBadge.vue';
import AgButton from './AgButton.vue';
import AgCreditCard from './AgCreditCard.vue';
import AgFormField from './AgFormField.vue';
import AgInput from './AgInput.vue';
import { brandLabel, detectBrand, maskCardNumber, maskExpiry, normalizeHolder, type CardValues } from '@/shared/cards/brands';
import { __ } from '@/shared/i18n';

/**
 * Card number, holder and expiry, with the 3D card above them following what is typed. There is
 * no security code field: it is never saved. The fields carry `autocomplete="cc-*"`, so the
 * browser can fill them too. Extra fields (a nickname) go in the default slot.
 */
const model = defineModel<CardValues>({ required: true });

withDefaults(defineProps<{ errors?: Partial<Record<keyof CardValues, string>>; disabled?: boolean }>(), { errors: () => ({}), disabled: false });

const flipped = ref(false);
const brand = computed(() => detectBrand(model.value.number));

/**
 * Write the raw value first and the masked one on the next tick: when masking leaves the value
 * unchanged (a letter typed into the number), the input still renders it again without the letter.
 */
function update(field: keyof CardValues, value: string, mask: (raw: string) => string): void {
  model.value = { ...model.value, [field]: value };
  void nextTick(() => {
    model.value = { ...model.value, [field]: mask(value) };
  });
}

const number = computed({ get: () => model.value.number, set: (value: string | number) => update('number', String(value), maskCardNumber) });
const holder = computed({ get: () => model.value.holder, set: (value: string | number) => update('holder', String(value), normalizeHolder) });
const expiry = computed({ get: () => model.value.expiry, set: (value: string | number) => update('expiry', String(value), maskExpiry) });
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-5" data-ag-component="card-form">
    <div class="ag:mx-auto ag:flex ag:w-full ag:max-w-[22rem] ag:flex-col ag:items-center ag:gap-2">
      <AgCreditCard :number="model.number" :holder="model.holder" :expiry="model.expiry" :flipped="flipped">
        <template #back>{{ __('The security code is never saved: you type it at checkout.') }}</template>
      </AgCreditCard>
      <AgButton variant="ghost" size="sm" icon="refresh-cw" data-ag-action="card-flip" @click="flipped = !flipped">
        {{ flipped ? __('Show the front') : __('Show the back') }}
      </AgButton>
    </div>

    <div class="ag:flex ag:flex-col ag:gap-4" @focusin="flipped = false">
      <AgFormField :label="__('Card number')" :error="errors.number" required>
        <AgInput v-model="number" inputmode="numeric" autocomplete="cc-number" placeholder="0000 0000 0000 0000" :maxlength="23" :disabled="disabled" class="ag:tabular-nums">
          <template v-if="brand" #end>
            <AgBadge class="ag:mr-2">{{ brandLabel(brand) }}</AgBadge>
          </template>
        </AgInput>
      </AgFormField>
      <AgFormField :label="__('Name on card')" :error="errors.holder" required>
        <AgInput v-model="holder" autocomplete="cc-name" :maxlength="64" :disabled="disabled" />
      </AgFormField>
      <div class="ag:grid ag:grid-cols-2 ag:gap-3">
        <AgFormField :label="__('Expiry')" :error="errors.expiry" required>
          <AgInput v-model="expiry" inputmode="numeric" autocomplete="cc-exp" :placeholder="__('MM/YY')" :maxlength="5" :disabled="disabled" />
        </AgFormField>
        <slot />
      </div>
    </div>
  </div>
</template>
