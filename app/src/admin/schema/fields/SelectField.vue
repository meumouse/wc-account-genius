<script setup lang="ts">
import { computed } from 'vue';
import AgRadioGroup from '@/shared/ui/AgRadioGroup.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
const props = defineProps<{ field: FieldDefinition }>();

const value = computed({
  get: () => String(model.value ?? ''),
  set: (selected: string) => (model.value = selected),
});

/** Few options read better as radio buttons. */
const asRadios = computed(() => props.field.options.length <= 3);
</script>

<template>
  <AgRadioGroup v-if="asRadios" v-model="value" :options="field.options" />
  <AgSelect v-else v-model="value" :options="field.options" />
</template>
