import { inject, nextTick, type ComputedRef, type InjectionKey } from 'vue';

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

/**
 * After a failed submission, moves the focus to the first field marked invalid inside `root` once the
 * messages have rendered: the field's description (AgFormField's error) is read as it gets the focus,
 * so the messages themselves are not live regions.
 */
export async function focusFirstInvalid(root: HTMLElement | null | undefined): Promise<void> {
  await nextTick();

  const invalid = root?.querySelector<HTMLElement>('[aria-invalid="true"]:not(:disabled)');

  // A group (radio group, star rating) is marked as a whole: its first control takes the focus, and
  // entering the group reads its description.
  const target = invalid?.matches(FOCUSABLE) ? invalid : invalid?.querySelector<HTMLElement>(FOCUSABLE);

  target?.focus();
}

const FOCUSABLE = 'input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled), button:not(:disabled), [tabindex]:not([tabindex="-1"])';

/**
 * Enter pressed to pick a suggestion or a command. `false` while an IME composes text (Chinese,
 * Japanese, Korean keyboards): that Enter confirms the composition. Safari doesn't flag it with
 * `isComposing`, only with keyCode 229.
 */
export function isCommitEnter(event: KeyboardEvent): boolean {
  return event.key === 'Enter' && !event.isComposing && event.keyCode !== 229;
}

/** Shared look of text-like controls; every value reads an input token (`--ag-input-*`). */
export const controlBase =
  'ag:block ag:w-full ag:rounded-(--ag-input-radius) ag:border ag:border-(--ag-input-border) ag:bg-(--ag-input-bg) ag:text-(--ag-input-text) ' +
  'ag:px-3 ag:text-sm ag:transition-colors ag:duration-(--ag-duration) ag:placeholder:text-(--ag-input-placeholder) ' +
  'ag:focus:outline-none ag:focus:border-2 ag:focus:border-(--ag-input-focus-border) ag:focus:shadow-none ' +
  'ag:disabled:cursor-not-allowed ag:disabled:opacity-60 ag:aria-invalid:border-danger';

export const controlSizes = {
  sm: 'ag:h-8',
  md: 'ag:h-10',
  lg: 'ag:h-12',
} as const;

export type ControlSize = keyof typeof controlSizes;
