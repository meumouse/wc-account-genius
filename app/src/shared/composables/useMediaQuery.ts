import { onBeforeUnmount, ref } from 'vue';

/**
 * Whether a media query matches, kept up to date. Only for things tied to the device (the Canvas shell
 * owns the viewport; the bottom bar is for phones): layouts inside the panel use container queries.
 *
 * @param query Media query, e.g. "(min-width: 1024px)".
 */
export function useMediaQuery(query: string) {
  const list = window.matchMedia(query);
  const matches = ref(list.matches);
  const onChange = (event: MediaQueryListEvent) => (matches.value = event.matches);

  list.addEventListener('change', onChange);
  onBeforeUnmount(() => list.removeEventListener('change', onChange));

  return matches;
}
