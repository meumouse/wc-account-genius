import { createCardVault, type CardVault } from '@/shared/cards/vault-client';
import { client } from '../api';
import { useSession } from '../stores/session';

let vault: CardVault | null = null;

/**
 * The customer's card vault (module card_vault), one per page: the vault key stays in memory while
 * the customer moves between screens and is forgotten when the vault locks itself.
 */
export function useCardVault(): CardVault {
  if (!vault) {
    const session = useSession();

    vault = createCardVault(client, {
      userId: session.user?.id ?? 0,
      lockMinutes: Number(session.settings('card_vault').lock_minutes ?? 10) || 10,
    });
  }

  return vault;
}

/** Whether the store offers the vault to this customer. */
export function useCardVaultEnabled(): boolean {
  const session = useSession();

  return session.isModuleActive('card_vault') && session.settings('card_vault').ready === true;
}
