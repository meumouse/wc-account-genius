<script setup lang="ts">
import { computed, inject } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import { __ } from '@/shared/i18n';
import { savedSecretsKey } from '../secrets';
import type { FieldDefinition } from '../../types';

/**
 * Write-only value (API keys, client secrets). The saved value never comes back: an empty value keeps
 * it, a new one replaces it and `null` removes it on save.
 */
const model = defineModel<unknown>();
const props = defineProps<{ field: FieldDefinition; label?: string }>();

const secrets = inject(savedSecretsKey, null);
const saved = computed(() => secrets?.value[props.field.key] === true);
const removing = computed(() => model.value === null);
const text = computed({
  get: () => (typeof model.value === 'string' ? model.value : ''),
  set: (value: string) => (model.value = value),
});
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-2" data-ag-component="secret-field">
    <div v-if="removing" class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
      <span class="ag:text-sm ag:text-muted">{{ __('The saved value will be removed when you save.') }}</span>
      <AgButton variant="ghost" size="sm" data-ag-action="keep-secret" @click="model = ''">{{ __('Keep it') }}</AgButton>
    </div>
    <template v-else>
      <AgInput
        v-model="text"
        type="password"
        autocomplete="new-password"
        :placeholder="saved ? __('Saved. Type a new value to replace it.') : field.placeholder || undefined"
      />
      <div v-if="saved && text === ''" class="ag:flex">
        <AgButton variant="ghost" size="sm" data-ag-action="remove-secret" @click="model = null">{{ __('Remove the saved value') }}</AgButton>
      </div>
    </template>
  </div>
</template>
