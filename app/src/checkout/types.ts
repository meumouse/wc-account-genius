import type { AdapterSpec, CardFiller } from './fill';

/** `window.accountGeniusCheckout`, printed by Modules\Card_Vault\Checkout_Integration. */
export interface CheckoutConfig {
  restUrl: string;
  nonce: string;
  userId: number;
  lockMinutes: number;
  surface: 'classic' | 'blocks';
  adapters: Record<string, AdapterSpec>;
}

declare global {
  interface Window {
    accountGeniusCheckout?: CheckoutConfig;
    /** Fillers of gateways the selectors can't describe, by gateway id (add-ons assign them). */
    accountGeniusCardFillers?: Record<string, CardFiller>;
    jQuery?: (target: unknown) => { on: (events: string, handler: () => void) => unknown; off: (events: string, handler: () => void) => unknown };
  }
}
