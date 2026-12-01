<script setup lang="ts">
/**
 * Actions at the end of a page form (Cancel, Save). In a narrow panel (a phone) the bar sticks to the
 * bottom of the screen while the form scrolls, edge to edge in its card, above the tab bar of the
 * Canvas dashboard (`--ag-bottom-bar`, which the shell sets to 0 while the keyboard is open), with
 * buttons sharing the width. Wider, it sits at the end of the form, the buttons on the right.
 */
</script>

<template>
  <div
    class="ag:sticky ag:bottom-[var(--ag-bottom-bar,0px)] ag:z-10 ag:-mx-(--ag-card-padding) ag:-mb-(--ag-card-padding) ag:flex ag:gap-2 ag:border-t ag:border-(--ag-card-border) ag:rounded-b-(--ag-card-radius) ag:bg-(--ag-card-bg) ag:px-(--ag-card-padding) ag:py-3 ag:*:min-w-0 ag:*:flex-1 ag:@2xl:static ag:@2xl:m-0 ag:@2xl:rounded-none ag:@2xl:justify-end ag:@2xl:border-0 ag:@2xl:bg-transparent ag:@2xl:p-0 ag:@2xl:*:flex-none"
    data-ag-component="action-bar"
  >
    <slot />
  </div>
</template>
