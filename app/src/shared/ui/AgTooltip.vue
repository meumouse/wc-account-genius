<script lang="ts">
import {
  Comment,
  Fragment,
  Teleport,
  Text,
  cloneVNode,
  defineComponent,
  h,
  isVNode,
  nextTick,
  onBeforeUnmount,
  ref,
  useId,
  type PropType,
  type VNode,
  type VNodeArrayChildren,
} from 'vue';

export type TooltipPlacement = 'top' | 'bottom' | 'left' | 'right';

/** Gap between the trigger and the tooltip, and the margin kept from the viewport edges (px). */
const GAP = 8;
const EDGE = 4;

/** Time a pointer has to rest on a trigger before its tooltip shows (ms). */
const SHOW_DELAY = 250;

/** Moving from one trigger to the next within this time shows the next tooltip at once (ms). */
const WARM_WINDOW = 400;

/** Time the pointer has to leave the trigger for the tooltip (WCAG 1.4.13: hoverable). */
const HIDE_DELAY = 100;

let lastHiddenAt = 0;

/** Closes the tooltip on screen, so a new one replaces it. */
let closeActive: (() => void) | null = null;

function flatten(nodes: VNodeArrayChildren): VNode[] {
  return nodes.flatMap((node) => {
    if (!isVNode(node)) {
      return [];
    }

    return node.type === Fragment && Array.isArray(node.children) ? flatten(node.children) : [node];
  });
}

/**
 * Short label shown next to a control while it is hovered or focused with the keyboard: the
 * replacement for the native `title` attribute, which shows late, can't be styled, never shows on
 * keyboard focus and is read twice by some screen readers.
 *
 * It wraps one element or component without adding markup (attributes given to the tooltip land on
 * it too), so layout and child selectors of the parent keep working. The bubble is teleported to the
 * app portal with fixed coordinates, above modals, so no scroll container or the container-query
 * wrapper clips it; it flips to the other side when there is no room. It is visual only: when the
 * text repeats the trigger's accessible name (icon buttons with `aria-label`), pass
 * `:describe="false"`; otherwise the trigger gets the text as its description. Touch taps don't open
 * it (the label is still there for assistive technology); Escape closes it.
 */
export default defineComponent({
  name: 'AgTooltip',
  inheritAttrs: false,
  props: {
    text: { type: String, default: '' },
    placement: { type: String as PropType<TooltipPlacement>, default: 'top' },
    /** Wire the text as the trigger's accessible description (skip it when it repeats the name). */
    describe: { type: Boolean, default: true },
    /** Render the trigger alone (e.g. labels that are already visible). */
    disabled: { type: Boolean, default: false },
  },
  setup(props, { slots, attrs }) {
    const id = `ag-tooltip-${useId()}`;
    const visible = ref(false);
    const style = ref<Record<string, string>>({});
    const bubble = ref<HTMLElement | null>(null);

    let anchor: HTMLElement | null = null;
    let byFocus = false;
    let showTimer: ReturnType<typeof setTimeout> | undefined;
    let hideTimer: ReturnType<typeof setTimeout> | undefined;

    function clearTimers(): void {
      clearTimeout(showTimer);
      clearTimeout(hideTimer);
    }

    function position(): void {
      const tip = bubble.value;

      if (!anchor || !tip) {
        return;
      }

      const rect = anchor.getBoundingClientRect();
      const width = tip.offsetWidth;
      const height = tip.offsetHeight;
      const viewportWidth = document.documentElement.clientWidth;
      const viewportHeight = document.documentElement.clientHeight;
      let side = props.placement;

      if (side === 'top' && rect.top - height - GAP < EDGE) {
        side = 'bottom';
      } else if (side === 'bottom' && rect.bottom + height + GAP > viewportHeight - EDGE) {
        side = 'top';
      } else if (side === 'left' && rect.left - width - GAP < EDGE) {
        side = 'right';
      } else if (side === 'right' && rect.right + width + GAP > viewportWidth - EDGE) {
        side = 'left';
      }

      let top: number;
      let left: number;

      if (side === 'top' || side === 'bottom') {
        top = side === 'top' ? rect.top - height - GAP : rect.bottom + GAP;
        left = rect.left + rect.width / 2 - width / 2;
      } else {
        top = rect.top + rect.height / 2 - height / 2;
        left = side === 'left' ? rect.left - width - GAP : rect.right + GAP;
      }

      left = Math.min(Math.max(left, EDGE), viewportWidth - width - EDGE);
      top = Math.min(Math.max(top, EDGE), viewportHeight - height - EDGE);

      style.value = { top: `${Math.round(top)}px`, left: `${Math.round(left)}px` };
    }

    function onKeydown(event: KeyboardEvent): void {
      if (event.key === 'Escape') {
        // Opened by keyboard focus: the first Escape only closes the tooltip (a dialog around it stays).
        if (byFocus) {
          event.stopPropagation();
        }

        hide(0);
      }
    }

    function onViewportChange(): void {
      hide(0);
    }

    function listen(on: boolean): void {
      if (on) {
        document.addEventListener('keydown', onKeydown, true);
        window.addEventListener('scroll', onViewportChange, true);
        window.addEventListener('resize', onViewportChange);
      } else {
        document.removeEventListener('keydown', onKeydown, true);
        window.removeEventListener('scroll', onViewportChange, true);
        window.removeEventListener('resize', onViewportChange);
      }
    }

    function hideNow(): void {
      hide(0);
    }

    function show(target: HTMLElement, delay: number, focus: boolean): void {
      if (!props.text) {
        return;
      }

      clearTimers();
      anchor = target;
      byFocus = focus;

      showTimer = setTimeout(async () => {
        if (!visible.value) {
          // One tooltip at a time (a focused trigger and a hovered one).
          if (closeActive && closeActive !== hideNow) {
            closeActive();
          }

          closeActive = hideNow;
          style.value = { top: '0px', left: '0px', visibility: 'hidden' };
          visible.value = true;
          listen(true);
        }

        await nextTick();
        position();
      }, delay);
    }

    function hide(delay = HIDE_DELAY): void {
      clearTimers();

      hideTimer = setTimeout(() => {
        if (visible.value) {
          visible.value = false;
          lastHiddenAt = Date.now();
          listen(false);

          if (closeActive === hideNow) {
            closeActive = null;
          }
        }
      }, delay);
    }

    onBeforeUnmount(() => {
      clearTimers();

      if (visible.value) {
        listen(false);
      }

      if (closeActive === hideNow) {
        closeActive = null;
      }
    });

    const handlers = {
      onPointerenter(event: PointerEvent) {
        if (event.pointerType !== 'touch') {
          show(event.currentTarget as HTMLElement, Date.now() - lastHiddenAt < WARM_WINDOW || visible.value ? 0 : SHOW_DELAY, false);
        }
      },
      onPointerleave() {
        if (!byFocus) {
          hide();
        }
      },
      // focusin/focusout: the focusable control may sit inside the trigger (a label around a file input).
      onFocusin(event: FocusEvent) {
        // Keyboard focus only: a tap or a click focuses the control too.
        if ((event.target as HTMLElement).matches(':focus-visible')) {
          show(event.currentTarget as HTMLElement, 0, true);
        }
      },
      onFocusout() {
        hide(0);
      },
      onPointerdown() {
        hide(0);
      },
    };

    return () => {
      const active = !props.disabled && props.text !== '';
      const extra: Record<string, unknown> = { ...attrs };

      if (active) {
        Object.assign(extra, handlers);

        if (props.describe) {
          extra['aria-describedby'] = [attrs['aria-describedby'], `${id}-text`].filter(Boolean).join(' ');
        }
      }

      let applied = false;
      const nodes = flatten(slots.default?.() ?? []).map((node) => {
        if (applied || node.type === Comment || node.type === Text) {
          return node;
        }

        applied = true;

        return cloneVNode(node, extra, true);
      });

      if (active && props.describe) {
        nodes.push(h(Teleport, { to: '[data-ag-portal]', defer: true }, [h('span', { id: `${id}-text`, hidden: true }, props.text)]));
      }

      if (visible.value && active) {
        nodes.push(
          h(Teleport, { to: '[data-ag-portal]' }, [
            h(
              'span',
              {
                ref: bubble,
                // Visual only: the text reaches assistive technology through the trigger.
                'aria-hidden': 'true',
                style: style.value,
                class:
                  'ag:fixed ag:z-[100020] ag:block ag:max-w-[min(20rem,calc(100vw-0.5rem))] ag:rounded-(--ag-tooltip-radius) ag:bg-(--ag-tooltip-bg) ag:px-2 ag:py-1 ag:text-xs ag:font-medium ag:leading-snug ag:text-(--ag-tooltip-text) ag:animate-ag-fade-in',
                'data-ag-component': 'tooltip',
                onPointerenter: () => clearTimers(),
                onPointerleave: () => hide(),
              },
              props.text,
            ),
          ]),
        );
      }

      return nodes;
    };
  },
});
</script>
