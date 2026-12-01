<script setup lang="ts">
import { ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import type { ButtonSize, ButtonVariant } from '@/shared/ui/button';
import type { IconRef } from '@/shared/icons/types';

/**
 * A button that opens the file chooser and emits the picked file (MeuMouse admin design system,
 * as in Headpress). The chooser is cleared afterwards, so picking the same file again fires again.
 */
defineOptions({ inheritAttrs: false });

withDefaults(
  defineProps<{ accept?: string; variant?: ButtonVariant; size?: ButtonSize; icon?: IconRef | string; loading?: boolean; disabled?: boolean }>(),
  { accept: '', variant: 'outline', size: 'md', icon: undefined, loading: false, disabled: false },
);

const emit = defineEmits<{ select: [file: File] }>();

const input = ref<HTMLInputElement | null>(null);

function onChange(): void {
  const file = input.value?.files?.[0];

  if (file) {
    emit('select', file);
  }

  if (input.value) {
    input.value.value = '';
  }
}
</script>

<template>
  <AgButton v-bind="$attrs" :variant="variant" :size="size" :icon="icon" :loading="loading" :disabled="disabled" @click="input?.click()">
    <slot />
  </AgButton>
  <input ref="input" type="file" :accept="accept" class="ag:hidden" tabindex="-1" aria-hidden="true" @change="onChange" />
</template>
