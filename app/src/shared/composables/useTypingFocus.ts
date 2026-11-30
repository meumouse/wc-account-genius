import { onBeforeUnmount, onMounted, ref } from 'vue';

/** Inputs that open no on-screen keyboard. */
const NO_KEYBOARD = new Set(['checkbox', 'radio', 'button', 'submit', 'reset', 'range', 'color', 'file', 'image', 'hidden']);

function opensKeyboard(element: Element | null): boolean {
  if (element instanceof HTMLTextAreaElement) {
    return !element.readOnly;
  }

  if (element instanceof HTMLInputElement) {
    return !NO_KEYBOARD.has(element.type) && !element.readOnly;
  }

  return element instanceof HTMLElement && element.isContentEditable;
}

/**
 * Whether a field that opens the on-screen keyboard has the focus. Fixed bottom bars hide meanwhile:
 * on phones the keyboard would push them up over the field being filled.
 */
export function useTypingFocus() {
  const typing = ref(opensKeyboard(document.activeElement));

  const onFocusIn = (event: FocusEvent) => (typing.value = opensKeyboard(event.target as Element | null));
  const onFocusOut = (event: FocusEvent) => (typing.value = opensKeyboard(event.relatedTarget as Element | null));

  onMounted(() => {
    document.addEventListener('focusin', onFocusIn);
    document.addEventListener('focusout', onFocusOut);
  });
  onBeforeUnmount(() => {
    document.removeEventListener('focusin', onFocusIn);
    document.removeEventListener('focusout', onFocusOut);
  });

  return typing;
}
