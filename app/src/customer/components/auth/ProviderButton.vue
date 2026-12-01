<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import GoogleMark from '@/shared/icons/GoogleMark.vue';
import type { ButtonSize } from '@/shared/ui/button';
import { client } from '../../api';
import { whatsappIcon } from './whatsappIcon';
import type { AuthProvider } from '../../types';

/**
 * Button of a sign-in provider (`Auth\Providers`): opens its URL for the screen (`urls[context]`), or
 * asks its `start` route for one first (POST with the `context`). Failures are reported through `error`.
 */
const props = withDefaults(defineProps<{ provider: AuthProvider; context: 'login' | 'register'; size?: ButtonSize }>(), { size: 'md' });
const emit = defineEmits<{ error: [message: string] }>();

const busy = ref(false);
const label = computed(() => props.provider.labels?.[props.context] || props.provider.label);
const markSize = computed(() => (props.size === 'lg' ? 20 : 18));

async function go(): Promise<void> {
  busy.value = true;

  try {
    const url = props.provider.start
      ? (await client.requestUrl<{ url: string }>('POST', props.provider.start, { context: props.context })).url
      : (props.provider.urls?.[props.context] ?? '');

    if (!url) {
      throw new Error(label.value);
    }

    window.location.assign(url);
  } catch (reason) {
    busy.value = false;
    emit('error', reason instanceof Error ? reason.message : String(reason));
  }
}
</script>

<template>
  <AgButton variant="outline" block :size="size" :loading="busy" :data-ag-action="`${provider.id}-login`" @click="go">
    <template v-if="!busy">
      <GoogleMark v-if="provider.mark === 'google'" :size="markSize" />
      <AgIcon v-else-if="provider.mark === 'whatsapp'" :icon="whatsappIcon" :size="markSize" />
      <AgIcon v-else-if="provider.mark && typeof provider.mark === 'object'" :icon="provider.mark" :size="markSize" />
    </template>
    {{ label }}
  </AgButton>
</template>
