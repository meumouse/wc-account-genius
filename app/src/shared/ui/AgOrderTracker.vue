<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { OrderTracker } from '@/shared/commerce';
import { __ } from '@/shared/i18n';

/**
 * Steps of an order (placed → paid → being prepared → completed): done steps are filled, the first
 * pending one is the current step. Horizontal on wide containers, vertical on narrow ones. An order
 * that stopped (cancelled, refunded, failed) shows the steps it reached and its final state.
 */
const props = defineProps<{ tracker: OrderTracker; stateLabel?: string }>();

const current = computed(() => props.tracker.steps.findIndex((step) => !step.done));
const stopped = computed(() => ['cancelled', 'refunded', 'failed'].includes(props.tracker.state));
</script>

<template>
  <div class="ag:@container" data-ag-component="order-tracker">
    <ol class="ag:flex ag:flex-col ag:gap-0 ag:@xl:flex-row" :aria-label="__('Order progress', 'wc-account-genius')">
      <li
        v-for="(step, index) in tracker.steps"
        :key="step.key"
        class="ag:relative ag:flex ag:flex-1 ag:gap-3 ag:pb-6 ag:last:pb-0 ag:@xl:flex-col ag:@xl:items-center ag:@xl:pb-0 ag:@xl:text-center"
        :aria-current="index === current && !stopped ? 'step' : undefined"
      >
        <!-- Connector to the next step. -->
        <span
          v-if="index < tracker.steps.length - 1"
          aria-hidden="true"
          :class="[
            'ag:absolute ag:left-4 ag:top-8 ag:h-[calc(100%-2rem)] ag:w-0.5 ag:-translate-x-1/2 ag:@xl:left-[calc(50%+1rem)] ag:@xl:top-4 ag:@xl:h-0.5 ag:@xl:w-[calc(100%-2rem)] ag:@xl:translate-x-0',
            tracker.steps[index + 1]?.done ? 'ag:bg-(--ag-tracker-done)' : 'ag:bg-(--ag-tracker-pending)',
          ]"
        />
        <span
          :class="[
            'ag:relative ag:z-10 ag:flex ag:size-8 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-full ag:border-2',
            step.done ? 'ag:border-(--ag-tracker-done) ag:bg-(--ag-tracker-done) ag:text-primary-contrast' : index === current && !stopped ? 'ag:border-(--ag-tracker-done) ag:bg-(--ag-card-bg) ag:text-(--ag-tracker-done)' : 'ag:border-(--ag-tracker-pending) ag:bg-(--ag-card-bg) ag:text-muted',
          ]"
        >
          <AgIcon v-if="step.done" icon="check" :size="16" />
          <span v-else class="ag:text-xs ag:font-semibold">{{ index + 1 }}</span>
        </span>
        <div class="ag:min-w-0 ag:pt-1 ag:@xl:pt-2">
          <p :class="['ag:text-sm', step.done || index === current ? 'ag:font-medium ag:text-text' : 'ag:text-muted']">{{ step.label }}</p>
          <p v-if="step.date" class="ag:text-xs ag:text-muted">{{ step.date.formatted }}</p>
        </div>
      </li>
    </ol>
    <p v-if="stopped && stateLabel" class="ag:mt-4 ag:flex ag:items-center ag:gap-2 ag:rounded-control ag:bg-danger/10 ag:px-3 ag:py-2 ag:text-sm ag:text-danger" role="status">
      <AgIcon icon="x-circle" :size="18" />
      {{ stateLabel }}
    </p>
  </div>
</template>
