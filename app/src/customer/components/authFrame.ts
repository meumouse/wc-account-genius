import { computed, inject, type ComputedRef, type InjectionKey } from 'vue';

/** True when the guest screens sit on the split sign-in screen (the form without a card around it). */
export const authPlainKey: InjectionKey<ComputedRef<boolean>> = Symbol('ag-auth-plain');

export function useAuthPlain(): ComputedRef<boolean> {
  return inject(
    authPlainKey,
    computed(() => false),
  );
}
