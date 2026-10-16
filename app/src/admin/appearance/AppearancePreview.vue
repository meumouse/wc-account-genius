<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSpinner from '@/shared/ui/AgSpinner.vue';
import { __ } from '@/shared/i18n';
import { isAgMessage, type EditorMessage, type PreviewMessage, type PreviewView } from '@/shared/preview/protocol';

/**
 * The customer panel in an iframe (Frontend\Preview), driven over postMessage: the edited stylesheet
 * and layout are applied live, the screen follows `view`, and clicks select components when
 * inspecting.
 */
const props = defineProps<{
  url: string;
  css: string;
  layout: Record<string, unknown>;
  theme: 'light' | 'dark' | null;
  inspect: boolean;
  highlight: string[];
  device: 'desktop' | 'tablet' | 'phone';
}>();

const view = defineModel<PreviewView>('view', { required: true });
const emit = defineEmits<{ select: [components: string[]] }>();

const frame = ref<HTMLIFrameElement | null>(null);
const ready = ref(false);
const failed = ref(false);
let shownView: PreviewView | null = null;
let timer = 0;
let cssFrame = 0;

const widths = { desktop: '100%', tablet: '820px', phone: '390px' };
const width = computed(() => widths[props.device]);

function send(message: EditorMessage): void {
  if (ready.value) {
    frame.value?.contentWindow?.postMessage(JSON.parse(JSON.stringify(message)), window.location.origin);
  }
}

function sendAll(): void {
  send({ type: 'ag:css', css: props.css });
  send({ type: 'ag:layout', layout: props.layout });
  send({ type: 'ag:theme', theme: props.theme });
  send({ type: 'ag:inspect', enabled: props.inspect });
  send({ type: 'ag:highlight', targets: props.highlight });

  if (view.value !== 'dashboard') {
    shownView = view.value;
    send({ type: 'ag:navigate', view: view.value });
  }
}

function onMessage(event: MessageEvent): void {
  if (event.origin !== window.location.origin || event.source !== frame.value?.contentWindow || !isAgMessage<PreviewMessage>(event.data)) {
    return;
  }

  const message = event.data;

  if (message.type === 'ag:ready') {
    window.clearTimeout(timer);
    ready.value = true;
    failed.value = false;
    sendAll();
  } else if (message.type === 'ag:select') {
    emit('select', message.components);
  } else if (message.type === 'ag:route' && message.view && ready.value) {
    shownView = message.view;
    view.value = message.view;
  }
}

function load(): void {
  ready.value = false;
  failed.value = false;
  window.clearTimeout(timer);
  timer = window.setTimeout(() => (failed.value = !ready.value), 20000);

  if (frame.value) {
    frame.value.src = props.url;
  }
}

onMounted(() => {
  window.addEventListener('message', onMessage);
  load();
});

onBeforeUnmount(() => {
  window.removeEventListener('message', onMessage);
  window.clearTimeout(timer);
  window.cancelAnimationFrame(cssFrame);
});

// The stylesheet changes on every keystroke or color drag: one message per frame at most.
watch(
  () => props.css,
  () => {
    window.cancelAnimationFrame(cssFrame);
    cssFrame = window.requestAnimationFrame(() => send({ type: 'ag:css', css: props.css }));
  },
);
watch(() => props.layout, () => send({ type: 'ag:layout', layout: props.layout }), { deep: true });
watch(() => props.theme, () => send({ type: 'ag:theme', theme: props.theme }));
watch(() => props.inspect, () => send({ type: 'ag:inspect', enabled: props.inspect }));
watch(() => props.highlight, () => send({ type: 'ag:highlight', targets: props.highlight }));
watch(view, (value) => {
  if (value !== shownView) {
    shownView = value;
    send({ type: 'ag:navigate', view: value });
  }
});

defineExpose({ reload: load });
</script>

<template>
  <div class="ag:relative ag:flex ag:h-full ag:min-h-0 ag:justify-center ag:overflow-auto ag:bg-surface-muted ag:p-3" data-ag-preview>
    <iframe
      ref="frame"
      :title="__('Customer panel preview', 'wc-account-genius')"
      :style="{ width, maxWidth: '100%' }"
      class="ag:h-full ag:min-h-[480px] ag:shrink-0 ag:rounded-card ag:border ag:border-border ag:bg-white ag:shadow-card ag:transition-[width] ag:duration-300"
    />

    <div v-if="!ready && !failed" class="ag:absolute ag:inset-0 ag:flex ag:items-center ag:justify-center ag:gap-3 ag:bg-surface-muted/80 ag:text-sm ag:text-muted">
      <AgSpinner :size="20" />
      {{ __('Loading the preview…', 'wc-account-genius') }}
    </div>

    <div v-if="failed" class="ag:absolute ag:inset-0 ag:flex ag:items-center ag:justify-center ag:p-6">
      <AgNotice tone="warning" :title="__('The preview did not load', 'wc-account-genius')" class="ag:max-w-md">
        <p>{{ __('The My Account page could not be shown here. A security plugin, a redirect or a page cache may block it.', 'wc-account-genius') }}</p>
        <div class="ag:mt-3 ag:flex ag:flex-wrap ag:gap-2">
          <AgButton size="sm" variant="outline" icon="refresh-cw" @click="load">{{ __('Try again', 'wc-account-genius') }}</AgButton>
          <AgButton size="sm" variant="ghost" icon-end="arrow-up-right" :href="url" target="_blank">{{ __('Open in a new tab', 'wc-account-genius') }}</AgButton>
        </div>
      </AgNotice>
    </div>
  </div>
</template>
