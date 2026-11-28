<script setup lang="ts">
import { ref } from 'vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgFileUpload from '@/shared/ui/AgFileUpload.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgSpinner from '@/shared/ui/AgSpinner.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAvatar } from '../../composables/useAvatar';
import { useSession } from '../../stores/session';

/**
 * Customer card of the Classic panel: a large avatar with buttons to change or remove the picture (when
 * the Avatar module is on), the name and the e-mail. Removing the picture asks for confirmation first.
 */
withDefaults(defineProps<{ compact?: boolean; avatarOnly?: boolean }>(), { compact: false, avatarOnly: false });

const session = useSession();
const toasts = useToasts();
const avatar = useAvatar();
const confirmRemove = ref(false);

async function removePicture(): Promise<void> {
  await avatar.remove();
  confirmRemove.value = false;
}

const action = 'ag:absolute ag:flex ag:size-8 ag:items-center ag:justify-center ag:rounded-full ag:shadow-md ag:transition-transform ag:hover:scale-105 ag:focus-within:outline-2 ag:focus-within:outline-offset-2 ag:focus-within:outline-primary';
</script>

<template>
  <AgUserCard v-if="session.user && compact" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" />
  <AgUserCard v-else-if="session.user" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" stacked :avatar-only="avatarOnly">
    <template v-if="avatar.enabled.value" #avatar-actions>
      <span v-if="avatar.busy.value" class="ag:absolute ag:inset-0 ag:flex ag:items-center ag:justify-center ag:rounded-(--ag-avatar-radius) ag:bg-surface/70">
        <AgSpinner :size="22" />
      </span>
      <span v-if="session.user.has_avatar" class="ag:absolute ag:-left-1 ag:bottom-0 ag:*:size-8 ag:*:rounded-full ag:*:bg-(--ag-card-bg) ag:*:text-danger ag:*:shadow-md">
        <AgIconButton icon="trash" size="sm" variant="outline" :label="__('Remove picture')" :disabled="avatar.busy.value" data-ag-action="remove-avatar" @click="confirmRemove = true" />
      </span>
      <AgFileUpload
        variant="bare"
        :accept="avatar.accept"
        :max-bytes="avatar.maxBytes.value"
        :disabled="avatar.busy.value"
        :label="__('Change picture')"
        :class="[action, 'ag:-right-1 ag:bottom-0 ag:bg-primary ag:text-primary-contrast']"
        @select="avatar.change"
        @error="toasts.error($event)"
      >
        <AgIcon icon="image" :size="16" />
      </AgFileUpload>
      <AgConfirmDialog
        v-model:open="confirmRemove"
        :title="__('Remove your profile picture?')"
        :message="__('Your picture is deleted and the default one shows in its place. You can upload a new one at any time.')"
        :confirm-label="__('Remove picture')"
        danger
        :loading="avatar.busy.value"
        @confirm="removePicture"
      />
    </template>
  </AgUserCard>
</template>
