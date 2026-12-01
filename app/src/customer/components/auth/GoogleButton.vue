<script setup lang="ts">
import { ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import GoogleMark from '@/shared/icons/GoogleMark.vue';
import type { ButtonSize } from '@/shared/ui/button';

/**
 * "Continue with Google": asks the server for Google's consent screen (`start`) and opens it in this
 * tab. Google sends the browser back to the callback route, which returns to My Account. Failures to
 * start are reported through `error`.
 */
const props = withDefaults(defineProps<{ start: () => Promise<{ url: string }>; label: string; size?: ButtonSize }>(), { size: 'md' });
const emit = defineEmits<{ error: [message: string] }>();

const busy = ref(false);

async function go(): Promise<void> {
  busy.value = true;

  try {
    const { url } = await props.start();

    window.location.assign(url);
  } catch (reason) {
    busy.value = false;
    emit('error', reason instanceof Error ? reason.message : String(reason));
  }
}
</script>

<template>
  <AgButton variant="outline" block :size="size" :loading="busy" data-ag-action="google-login" @click="go">
    <GoogleMark v-if="!busy" :size="size === 'lg' ? 20 : 18" />
    {{ label }}
  </AgButton>
</template>
