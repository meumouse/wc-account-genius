import { ApiError } from '@/shared/api/client';
import { __, sprintf } from '@/shared/i18n';
import { brandLabel, detectBrand, type CardErrorCode, type CardValues } from './brands';

/** Words for a field error code of validateCard(). */
export function cardErrorMessage(code: CardErrorCode | undefined, values: CardValues): string {
  switch (code) {
    case 'number':
      return __('Check the card number.');
    case 'brand':
      return sprintf(__('The store does not accept %s cards.'), brandLabel(detectBrand(values.number)) || __('these'));
    case 'holder':
      return __('Enter the name as printed on the card.');
    case 'expiry':
      return __('Enter the expiry as MM/YY.');
    case 'expired':
      return __('This card has expired.');
    default:
      return '';
  }
}

/** What to tell the customer about a failed vault operation. */
export function vaultErrorMessage(reason: unknown): string {
  if (reason instanceof ApiError) {
    if (reason.code === 'vault_locked') {
      return __('Your card vault was locked. Unlock it again to continue.');
    }

    if (reason.message) {
      return reason.message;
    }
  }

  if (reason instanceof Error && reason.message === 'vault_unsupported') {
    return __('This browser can\'t open the card vault. Use an up-to-date browser on a secure (https) page.');
  }

  // WebCrypto failures (OperationError): a key that doesn't open the vault.
  return __('Your card vault could not be opened. Try again.');
}

/** Whether this browser can run the vault (WebCrypto needs a secure context). */
export function vaultSupported(): boolean {
  return typeof globalThis.crypto?.subtle?.deriveBits === 'function';
}
