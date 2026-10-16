/**
 * Class maps of AgButton and AgIconButton. Every value reads a component token
 * (`--ag-button-*`, see Appearance\Component_Schema), so the appearance settings restyle buttons by
 * changing variables only.
 */
export type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';
export type ButtonSize = 'sm' | 'md' | 'lg';

export const buttonBase =
  'ag:inline-flex ag:items-center ag:justify-center ag:gap-2 ag:whitespace-nowrap ag:select-none ag:rounded-(--ag-button-radius) ' +
  'ag:[font-weight:var(--ag-button-font-weight)] ag:[text-transform:var(--ag-button-text-transform)] ag:leading-none ' +
  'ag:transition-colors ag:duration-(--ag-duration) ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ' +
  'ag:disabled:opacity-50 ag:disabled:cursor-not-allowed ag:aria-busy:cursor-progress';

export const buttonVariants: Record<ButtonVariant, string> = {
  primary: 'ag:bg-(--ag-button-primary-bg) ag:text-(--ag-button-primary-text) ag:hover:bg-(--ag-button-primary-hover-bg)',
  secondary: 'ag:bg-(--ag-button-secondary-bg) ag:text-(--ag-button-secondary-text) ag:hover:bg-(--ag-button-secondary-hover-bg)',
  outline:
    'ag:border ag:border-(--ag-button-outline-border) ag:bg-transparent ag:text-(--ag-button-outline-text) ag:hover:border-(--ag-button-outline-hover-border) ag:hover:text-(--ag-button-outline-hover-border)',
  ghost: 'ag:bg-transparent ag:text-(--ag-button-ghost-text) ag:hover:bg-(--ag-button-ghost-hover-bg)',
  danger: 'ag:bg-(--ag-button-danger-bg) ag:text-(--ag-button-danger-text) ag:hover:opacity-90',
};

export const buttonSizes: Record<ButtonSize, string> = {
  sm: 'ag:h-8 ag:px-3 ag:text-sm',
  md: 'ag:h-10 ag:px-4 ag:text-sm',
  lg: 'ag:h-12 ag:px-6 ag:text-base',
};

export const iconButtonSizes: Record<ButtonSize, string> = {
  sm: 'ag:size-8',
  md: 'ag:size-10',
  lg: 'ag:size-12',
};

export function buttonClasses(variant: ButtonVariant = 'primary', size: ButtonSize = 'md', block = false): string {
  return `${buttonBase} ${buttonVariants[variant]} ${buttonSizes[size]}${block ? ' ag:w-full' : ''}`;
}

export function iconButtonClasses(variant: ButtonVariant = 'ghost', size: ButtonSize = 'md'): string {
  return `${buttonBase} ${buttonVariants[variant]} ${iconButtonSizes[size]} ag:p-0`;
}
