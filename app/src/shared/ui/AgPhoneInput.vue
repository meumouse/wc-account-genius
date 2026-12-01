<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Iti } from 'intl-tel-input';
import type { Iso2 } from 'intl-tel-input/data';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { controlBase, controlSizes, useFieldContext, type ControlSize } from './form';

/**
 * International phone number on intl-tel-input (the library Joinotify uses): country picker with
 * flags and search, dial code beside the number, formatting as you type and validation with Google's
 * libphonenumber. The model is the number in E.164 form (`+5511961234567`), empty while no digit is
 * typed; `valid` says whether it is a valid number, mobile unless `mobile-only` is off (null until
 * the validation data loads).
 *
 * The library, its stylesheet (flags included) and the validation data load on demand, outside the
 * first screen's bundle. The widget lives in `.ag-raw`, which the panel's reset skips (the reset
 * would strip the library's own styles); the field itself still reads the input tokens.
 */
const model = defineModel<string>({ default: '' });
/** ISO code of the selected country (upper case: "BR"). */
const country = defineModel<string>('country', { default: '' });
/** Whether the number is a valid mobile number; null while unknown. */
const valid = defineModel<boolean | null>('valid', { default: null });

const props = withDefaults(
  defineProps<{
    /** Country shown first (ISO code); the store's country usually. */
    defaultCountry?: string;
    size?: ControlSize;
    disabled?: boolean;
    autocomplete?: string;
    /** Icon at the end of the field. */
    icon?: string;
    id?: string;
    /** Stable field name, so the browser offers its saved number. */
    name?: string;
    /** Only mobile numbers are valid (WhatsApp); off, any valid number (landlines too). */
    mobileOnly?: boolean;
  }>(),
  { defaultCountry: '', size: 'md', disabled: false, autocomplete: 'tel', icon: 'phone', id: undefined, name: 'tel', mobileOnly: true },
);

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
const input = ref<HTMLInputElement | null>(null);
const ready = ref(false);

let iti: Iti | null = null;
let destroyed = false;

/** Library strings and country names in the page language (others fall back to English). */
const translations = {
  pt: () => import('intl-tel-input/i18n/pt'),
  es: () => import('intl-tel-input/i18n/es'),
} as const;

/** The field's look without its horizontal padding: intl-tel-input sets the left one for the dial code. */
const inputClasses = computed(() => [controlBase.replace('ag:px-3', 'ag:pr-10'), controlSizes[props.size]]);

/** The library's colors from the input tokens. */
const tokens = {
  '--iti-border-color': 'var(--ag-input-border)',
  '--iti-dropdown-bg': 'var(--ag-input-bg)',
  '--iti-hover-color': 'color-mix(in srgb, var(--ag-input-text) 8%, transparent)',
  '--iti-dialcode-color': 'var(--ag-input-placeholder)',
  '--iti-arrow-color': 'var(--ag-input-placeholder)',
  '--iti-search-icon-color': 'var(--ag-input-placeholder)',
  '--iti-spacer-horizontal': '12px',
  color: 'var(--ag-input-text)',
};

/** E.164 of what is typed: the library's answer once its data is in, digits with the dial code before. */
function current(): string {
  if (!iti || !input.value) {
    return '';
  }

  const digits = input.value.value.replace(/\D+/g, '');

  if (digits === '') {
    return '';
  }

  const number = iti.getNumber();

  return number !== '' ? number : `+${iti.getSelectedCountryData().dialCode ?? ''}${digits.replace(/^0+/, '')}`;
}

function sync(): void {
  if (!iti) {
    return;
  }

  const number = current();

  model.value = number;
  country.value = (iti.getSelectedCountryData().iso2 ?? '').toUpperCase();
  valid.value = number === '' ? null : iti.isValidNumber();
}

onMounted(async () => {
  const lang = (document.documentElement.lang || 'en').slice(0, 2).toLowerCase();
  const [{ default: intlTelInput }, i18n] = await Promise.all([
    import('intl-tel-input'),
    (lang in translations ? translations[lang as keyof typeof translations]() : Promise.resolve(null)).then((module) => module?.default).catch(() => undefined),
    import('intl-tel-input/build/css/intlTelInput.css'),
  ]);

  if (destroyed || !input.value) {
    return;
  }

  const instance = intlTelInput(input.value, {
    initialCountry: (country.value || props.defaultCountry || 'us').toLowerCase() as Iso2,
    separateDialCode: true,
    countrySearch: true,
    formatAsYouType: true,
    strictMode: true,
    useFullscreenPopup: false,
    fixDropdownWidth: true,
    autoPlaceholder: 'aggressive',
    validationNumberTypes: props.mobileOnly ? ['MOBILE'] : null,
    containerClass: 'ag:w-full',
    ...(i18n ? { i18n } : {}),
    loadUtils: () => import('intl-tel-input/utils'),
  });

  iti = instance;

  if (model.value !== '') {
    instance.setNumber(model.value);
  }

  input.value.addEventListener('countrychange', sync);
  ready.value = true;

  // Validation data arrives later: answer again with it.
  await instance.promise.catch(() => undefined);
  sync();
});

// A number set from outside (reset, prefill) shows in the field.
watch(model, (value) => {
  if (iti && value !== current()) {
    iti.setNumber(value);
    sync();
  }
});

watch(
  () => props.disabled,
  (value) => {
    if (input.value) {
      input.value.disabled = value;
    }
  },
);

onBeforeUnmount(() => {
  destroyed = true;
  input.value?.removeEventListener('countrychange', sync);
  iti?.destroy();
  iti = null;
});
</script>

<template>
  <div class="ag-raw ag:relative ag:w-full" :style="tokens" data-ag-component="input" data-ag-variant="phone" :data-ag-ready="ready || undefined">
    <input
      :id="inputId"
      ref="input"
      type="tel"
      inputmode="tel"
      :autocomplete="autocomplete"
      :name="name"
      :disabled="disabled"
      :required="field?.required.value || undefined"
      :aria-invalid="field?.invalid.value || undefined"
      :aria-describedby="field?.describedBy.value"
      :class="inputClasses"
      @input="sync"
    />
    <AgIcon v-if="icon" :icon="icon" :size="18" class="ag:pointer-events-none ag:absolute ag:right-3 ag:top-1/2 ag:z-[2] ag:-translate-y-1/2 ag:text-muted" />
  </div>
</template>
