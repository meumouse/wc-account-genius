import { computed, ref } from 'vue';
import { customerApi, uploadAvatar } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

/** Profile picture of the customer (Avatar module): upload, removal and the busy state they share. */
export function useAvatar() {
  const session = useSession();
  const toasts = useToasts();
  const busy = ref(false);

  const enabled = computed(() => session.isModuleActive('avatar'));
  const maxBytes = computed(() => Number(session.settings('avatar').max_file_size ?? 2048) * 1024);
  const accept = 'image/jpeg,image/png,image/gif,image/webp';

  async function change(file: File): Promise<void> {
    busy.value = true;

    try {
      const { url } = await uploadAvatar(file);

      session.setUser({ avatar: url, has_avatar: true });
      toasts.success(__('Profile picture updated.', 'wc-account-genius'));
    } catch (reason) {
      toasts.error(reason instanceof Error ? reason.message : String(reason));
    } finally {
      busy.value = false;
    }
  }

  async function remove(): Promise<void> {
    busy.value = true;

    try {
      const { url } = await customerApi.deleteAvatar();

      session.setUser({ avatar: url, has_avatar: false });
    } catch (reason) {
      toasts.error(reason instanceof Error ? reason.message : String(reason));
    } finally {
      busy.value = false;
    }
  }

  return { enabled, maxBytes, accept, busy, change, remove };
}
