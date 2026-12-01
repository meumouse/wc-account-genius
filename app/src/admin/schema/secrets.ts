import type { ComputedRef, InjectionKey } from 'vue';

/**
 * Which `secret` fields of the module being edited have a saved value (the admin API never sends the
 * value back). Provided by `ModuleSettingsCard`, read by `SecretField`.
 */
export const savedSecretsKey: InjectionKey<ComputedRef<Record<string, boolean>>> = Symbol('agSavedSecrets');
