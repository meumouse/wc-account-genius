<script setup lang="ts">
import { ref } from 'vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue';
import Icon from '@/shared/icons/Icon.vue';
import { client } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import type { AccountConnection } from '../types';

/**
 * Sign-in providers of plugins the customer can link to the account (`Auth\Providers`, `account`):
 * link one (the provider's own page, which comes back here) or unlink it.
 */
const props = defineProps<{ connections: AccountConnection[] }>();
const emit = defineEmits<{ update: [connections: AccountConnection[]] }>();

const toasts = useToasts();
const unlinking = ref<AccountConnection | null>(null);
const busy = ref(false);

async function unlink(): Promise<void> {
  if (!unlinking.value) {
    return;
  }

  busy.value = true;

  try {
    const result = await client.request<{ connections: AccountConnection[] }>('DELETE', `customer/connections/${unlinking.value.id}`);

    emit('update', result.connections);
    unlinking.value = null;
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : __('The request failed.'));
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <Card v-if="props.connections.length" :title="__('Connected accounts')" data-ag-widget="connected-accounts">
    <ul class="ag:flex ag:flex-col ag:divide-y ag:divide-border">
      <li v-for="connection in connections" :key="connection.id" class="ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:py-3 ag:first:pt-0 ag:last:pb-0">
        <Icon v-if="connection.mark && typeof connection.mark === 'object'" :icon="connection.mark" :size="22" class="ag:shrink-0" />
        <div class="ag:min-w-0 ag:flex-1">
          <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:text-sm ag:font-medium ag:text-text">
            {{ connection.label }}
            <Badge :tone="connection.linked ? 'success' : 'neutral'">{{ connection.linked ? __('Linked') : __('Not linked') }}</Badge>
          </p>
          <p v-if="connection.detail" class="ag:truncate ag:text-xs ag:text-muted">{{ connection.detail }}</p>
        </div>
        <Button v-if="!connection.linked && connection.link_url" :href="connection.link_url" variant="outline" size="sm" :data-ag-action="`${connection.id}-link`">{{ __('Link account') }}</Button>
        <Button v-else-if="connection.can_unlink" variant="ghost" size="sm" :data-ag-action="`${connection.id}-unlink`" @click="unlinking = connection">{{ __('Unlink') }}</Button>
      </li>
    </ul>

    <ConfirmDialog
      :open="unlinking !== null"
      :title="__('Unlink this account?')"
      :message="__('You will no longer be able to sign in with it.')"
      danger
      :confirm-label="__('Unlink')"
      :loading="busy"
      @update:open="!$event && (unlinking = null)"
      @confirm="unlink"
    />
  </Card>
</template>
