import { reactive, readonly } from 'vue';
import type { NoticeTone } from '@/shared/ui/AgNotice.vue';

export interface Toast {
  id: number;
  tone: NoticeTone;
  message: string;
  title?: string;
  /** Milliseconds before it closes on its own; 0 stays until dismissed. */
  timeout: number;
}

const state = reactive<{ toasts: Toast[] }>({ toasts: [] });
let next = 1;

/**
 * App-wide toast queue (one per app instance on the page). Toasts disappear after `timeout` ms;
 * errors stay until dismissed.
 */
export function useToasts() {
  function dismiss(id: number): void {
    const index = state.toasts.findIndex((toast) => toast.id === id);

    if (index !== -1) {
      state.toasts.splice(index, 1);
    }
  }

  function show(tone: NoticeTone, message: string, options: { title?: string; timeout?: number } = {}): number {
    const id = next++;
    const timeout = options.timeout ?? (tone === 'error' ? 0 : 4000);

    state.toasts.push({ id, tone, message, title: options.title, timeout });

    if (timeout > 0) {
      window.setTimeout(() => dismiss(id), timeout);
    }

    return id;
  }

  return {
    toasts: readonly(state).toasts,
    show,
    dismiss,
    success: (message: string, options?: { title?: string; timeout?: number }) => show('success', message, options),
    error: (message: string, options?: { title?: string; timeout?: number }) => show('error', message, options),
    info: (message: string, options?: { title?: string; timeout?: number }) => show('info', message, options),
  };
}
