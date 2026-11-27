import { computed, inject, onBeforeUnmount, provide, ref, shallowReactive, type ComputedRef, type InjectionKey, type Ref } from 'vue';

/**
 * One form of the current screen (a module's settings, the navigation tabs…) as the shell's save bar
 * sees it.
 */
export interface ScreenForm {
  dirty: Ref<boolean> | ComputedRef<boolean>;
  save: () => Promise<void>;
  discard: () => void;
}

export interface SettingsScreen {
  /** At least one form is registered: the shell shows the save bar. */
  active: ComputedRef<boolean>;
  dirty: ComputedRef<boolean>;
  saving: Ref<boolean>;
  register: (form: ScreenForm) => () => void;
  saveAll: () => Promise<void>;
  discardAll: () => void;
}

const screenKey: InjectionKey<SettingsScreen> = Symbol('ag-settings-screen');

/**
 * Created by the admin shell (App.vue): every form of the routed screen registers here, and the
 * single sticky save bar saves or discards them all, like the Joinotify settings screen.
 */
export function provideSettingsScreen(): SettingsScreen {
  // Shallow: the forms keep their refs (a deep reactive Set would unwrap them).
  const forms = shallowReactive(new Set<ScreenForm>());
  const saving = ref(false);

  const screen: SettingsScreen = {
    active: computed(() => forms.size > 0),
    dirty: computed(() => [...forms].some((form) => form.dirty.value)),
    saving,
    register(form) {
      forms.add(form);

      return () => forms.delete(form);
    },
    async saveAll() {
      saving.value = true;

      try {
        // Sequential: each save refreshes the bootstrap the next form compares against.
        for (const form of [...forms]) {
          if (form.dirty.value) {
            await form.save();
          }
        }
      } finally {
        saving.value = false;
      }
    },
    discardAll() {
      forms.forEach((form) => form.discard());
    },
  };

  provide(screenKey, screen);

  return screen;
}

/**
 * Register a form with the shell's save bar for the lifetime of the calling component. Returns false
 * outside the shell (an add-on mounting the component elsewhere), so the caller keeps its own buttons.
 */
export function useScreenForm(form: ScreenForm): boolean {
  const screen = inject(screenKey, null);

  if (!screen) {
    return false;
  }

  onBeforeUnmount(screen.register(form));

  return true;
}
