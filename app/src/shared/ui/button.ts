/**
 * Class maps of AgButton. Variants and sizes live here, not in CSS: every value reads a token, so the
 * appearance settings restyle buttons by changing variables only.
 */
export type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';
export type ButtonSize = 'sm' | 'md' | 'lg';

export const buttonBase =
  'ag:inline-flex ag:items-center ag:justify-center ag:gap-2 ag:font-medium ag:rounded-control ag:transition-colors ag:duration-150 ' +
  'ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:disabled:opacity-50 ag:disabled:cursor-not-allowed';

export const buttonVariants: Record<ButtonVariant, string> = {
  primary: 'ag:bg-primary ag:text-primary-contrast ag:hover:bg-primary-hover',
  secondary: 'ag:bg-secondary ag:text-secondary-contrast ag:hover:bg-secondary-hover',
  outline: 'ag:border ag:border-border ag:bg-surface ag:text-text ag:hover:border-primary ag:hover:text-primary',
  ghost: 'ag:bg-transparent ag:text-text ag:hover:bg-background',
  danger: 'ag:bg-danger ag:text-white ag:hover:opacity-90',
};

export const buttonSizes: Record<ButtonSize, string> = {
  sm: 'ag:h-8 ag:px-3 ag:text-sm',
  md: 'ag:h-10 ag:px-4 ag:text-sm',
  lg: 'ag:h-12 ag:px-6 ag:text-base',
};

export function buttonClasses(variant: ButtonVariant = 'primary', size: ButtonSize = 'md'): string {
  return `${buttonBase} ${buttonVariants[variant]} ${buttonSizes[size]}`;
}
