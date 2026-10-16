import { ref, shallowRef, watch, type Ref, type WatchSource } from 'vue';

/**
 * Load data for a view, with loading and error states. Reloads when a watched source changes.
 *
 * @param fetcher Async loader.
 * @param sources Reactive sources that trigger a reload (route params…).
 */
export function useResource<T>(fetcher: () => Promise<T>, sources: WatchSource[] = []) {
  const data = shallowRef<T | null>(null) as Ref<T | null>;
  const loading = ref(true);
  const error = ref('');

  async function load(): Promise<void> {
    loading.value = true;
    error.value = '';

    try {
      data.value = await fetcher();
    } catch (reason) {
      error.value = reason instanceof Error ? reason.message : String(reason);
    } finally {
      loading.value = false;
    }
  }

  if (sources.length) {
    watch(sources, load);
  }

  void load();

  return { data, loading, error, reload: load };
}
