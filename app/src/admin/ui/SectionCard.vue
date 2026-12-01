<script setup lang="ts">
/**
 * Titled block of the MeuMouse admin design system (a group of settings, a tool, a status panel).
 * `plain` drops the card chrome so the block sits directly inside a SettingsPanel; `flush` drops the
 * body padding (edge-to-edge lists); `tone="danger"` marks destructive tools. Slots: the content
 * (default), `title-extra` (next to the title: a status badge), `actions` (top right) and `footer`.
 */
withDefaults(
  defineProps<{
    title?: string;
    description?: string;
    eyebrow?: string;
    plain?: boolean;
    flush?: boolean;
    tone?: 'default' | 'danger';
  }>(),
  { title: '', description: '', eyebrow: '', plain: false, flush: false, tone: 'default' },
);
</script>

<template>
  <section
    :class="[
      'ag:flex ag:min-w-0 ag:flex-col ag:gap-4',
      plain ? '' : 'ag:overflow-hidden ag:rounded-lg ag:border ag:bg-white',
      plain ? '' : tone === 'danger' ? 'ag:border-red-200' : 'ag:border-slate-200',
      plain || flush ? '' : 'ag:p-5',
    ]"
    data-ag-component="admin-section-card"
  >
    <div
      v-if="title || eyebrow || $slots.actions"
      :class="['ag:flex ag:flex-wrap ag:items-start ag:justify-between ag:gap-4', flush && !plain ? 'ag:px-5 ag:pt-5' : '']"
    >
      <div class="ag:min-w-0">
        <p v-if="eyebrow" class="ag:text-xs ag:font-semibold ag:uppercase ag:tracking-[0.2em] ag:text-shell-500">{{ eyebrow }}</p>
        <div v-if="title" :class="['ag:flex ag:flex-wrap ag:items-center ag:gap-2', eyebrow ? 'ag:mt-1' : '']">
          <h2 :class="['ag:text-xl ag:font-semibold', tone === 'danger' ? 'ag:text-danger' : 'ag:text-ink']">{{ title }}</h2>
          <slot name="title-extra" />
        </div>
        <p v-if="description" class="ag:mt-2 ag:max-w-3xl ag:text-sm ag:leading-6 ag:text-muted">{{ description }}</p>
      </div>
      <div v-if="$slots.actions" class="ag:flex ag:shrink-0 ag:flex-wrap ag:items-center ag:gap-2">
        <slot name="actions" />
      </div>
    </div>

    <slot />

    <div
      v-if="$slots.footer"
      :class="['ag:flex ag:flex-wrap ag:items-center ag:justify-end ag:gap-2 ag:border-t ag:border-slate-100 ag:pt-4', flush && !plain ? 'ag:px-5 ag:pb-5' : '']"
    >
      <slot name="footer" />
    </div>
  </section>
</template>
