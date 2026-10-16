import { inject, type ComputedRef, type InjectionKey } from 'vue';

/**
 * Context AgFormField gives its control: ids for the label, hint and error, and the field state.
 */
export interface FieldContext {
  id: string;
  describedBy: ComputedRef<string | undefined>;
  invalid: ComputedRef<boolean>;
  required: ComputedRef<boolean>;
}

export const fieldKey: InjectionKey<FieldContext> = Symbol('ag-field');

export function useFieldContext(): FieldContext | null {
  return inject(fieldKey, null);
}

/** Shared look of text-like controls; every value reads an input token (`--ag-input-*`). */
export const controlBase =
  'ag:block ag:w-full ag:rounded-(--ag-input-radius) ag:border ag:border-(--ag-input-border) ag:bg-(--ag-input-bg) ag:text-(--ag-input-text) ' +
  'ag:px-3 ag:text-sm ag:transition-colors ag:duration-(--ag-duration) ag:placeholder:text-(--ag-input-placeholder) ' +
  'ag:focus:outline-none ag:focus:border-(--ag-input-focus-border) ag:focus:ring-3 ag:focus:ring-(--ag-input-focus-border)/15 ' +
  'ag:disabled:cursor-not-allowed ag:disabled:opacity-60 ag:aria-invalid:border-danger ag:aria-invalid:ring-danger/15';

export const controlSizes = {
  sm: 'ag:h-8',
  md: 'ag:h-10',
  lg: 'ag:h-12',
} as const;

export type ControlSize = keyof typeof controlSizes;
