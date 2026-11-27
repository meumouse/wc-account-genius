<script setup lang="ts">
/**
 * White content panel of the MeuMouse admin design system: holds the active screen below the tabs.
 * `flush` drops the inner padding (editors that manage their own layout).
 */
withDefaults(defineProps<{ flush?: boolean }>(), { flush: false });
</script>

<template>
  <section
    :class="['ag:rounded-lg ag:bg-white ag:ring-1 ag:ring-slate-100', flush ? '' : 'ag:px-5 ag:py-6 ag:@3xl:px-10 ag:@3xl:py-10']"
    data-ag-component="admin-settings-panel"
  >
    <slot />
  </section>
</template>
