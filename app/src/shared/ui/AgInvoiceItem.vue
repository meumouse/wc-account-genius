<script setup lang="ts">
import AgButton from './AgButton.vue';
import AgCopyField from './AgCopyField.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { OrderInvoice } from '@/shared/commerce';
import { __, sprintf } from '@/shared/i18n';

/**
 * One invoice of an order (Account_Genius/Orders/Invoices): its title and date, the reference to
 * copy (an NF-e access key) and a button per file (PDF, XML).
 */
defineProps<{ invoice: OrderInvoice }>();
</script>

<template>
  <div class="ag:flex ag:min-w-0 ag:flex-col ag:gap-3" data-ag-component="invoice-item">
    <div class="ag:flex ag:items-center ag:gap-3">
      <span class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary/10 ag:text-primary">
        <AgIcon icon="receipt" :size="20" />
      </span>
      <div class="ag:min-w-0 ag:flex-1">
        <p class="ag:truncate ag:font-medium ag:text-text">{{ invoice.title }}</p>
        <p v-if="invoice.description || invoice.date" class="ag:truncate ag:text-xs ag:text-muted">
          {{ [invoice.description, invoice.date ? sprintf(__('Issued on %s'), invoice.date.formatted) : ''].filter(Boolean).join(' · ') }}
        </p>
      </div>
    </div>
    <div v-if="invoice.reference" class="ag:flex ag:flex-col ag:gap-1">
      <span v-if="invoice.reference.label" class="ag:text-xs ag:text-muted">{{ invoice.reference.label }}</span>
      <AgCopyField :value="invoice.reference.value" />
    </div>
    <div v-if="invoice.documents.length" class="ag:flex ag:flex-wrap ag:gap-2">
      <AgButton
        v-for="document in invoice.documents"
        :key="document.url"
        :href="document.url"
        target="_blank"
        variant="outline"
        size="sm"
        icon="file-detail"
        data-ag-action="invoice-document"
      >
        {{ document.label || __('Open') }}
      </AgButton>
    </div>
  </div>
</template>
