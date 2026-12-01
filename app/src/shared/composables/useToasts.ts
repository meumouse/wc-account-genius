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

/** Corner (or edge center) of the viewport the toasts stack in. */
export type ToastPosition = 'top-right' | 'top-center' | 'top-left' | 'bottom-right' | 'bottom-center' | 'bottom-left';

/** Look of a toast: a colored header (MeuMouse) or a plain card with a colored accent. */
export type ToastStyle = 'header' | 'minimal';

export interface ToastOptions {
  title?: string;
  timeout?: number;
}

const state = reactive<{ toasts: Toast[] }>({ toasts: [] });
const defaults = { timeout: 4000 };
let next = 1;

/**
 * Default lifetime of the toasts shown from now on (the customer panel follows the appearance
 * layout). Errors still stay until dismissed unless a toast sets its own timeout.
 *
 * @param timeout Milliseconds; 0 keeps every toast until dismissed.
 */
export function setToastTimeout(timeout: number): void {
  defaults.timeout = Number.isFinite(timeout) && timeout >= 0 ? timeout : 4000;
}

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

  function show(tone: NoticeTone, message: string, options: ToastOptions = {}): number {
    const id = next++;
    const timeout = options.timeout ?? (tone === 'error' ? 0 : defaults.timeout);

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
    success: (message: string, options?: ToastOptions) => show('success', message, options),
    error: (message: string, options?: ToastOptions) => show('error', message, options),
    info: (message: string, options?: ToastOptions) => show('info', message, options),
    warning: (message: string, options?: ToastOptions) => show('warning', message, options),
  };
}
