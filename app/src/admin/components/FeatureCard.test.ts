// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { nextTick } from 'vue';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import FeatureCard from './FeatureCard.vue';
import { useAppStore } from '../stores/app';
import type { Bootstrap, FieldDefinition, ModuleInfo } from '../types';

const field: FieldDefinition = {
  key: 'max_file_size',
  type: 'text',
  label: 'Maximum file size (KB)',
  description: '',
  default: '2048',
  visibility: 'public',
  required: false,
  pattern: '',
  placeholder: '',
  options: [],
  fields: [],
  section: 'general',
  depends_on: {},
  min: null,
  max: null,
  step: null,
  integer: false,
  max_items: null,
  item_label: '',
};

function moduleInfo(overrides: Partial<ModuleInfo> = {}): ModuleInfo {
  return {
    id: 'avatar',
    label: 'Profile picture',
    description: 'Let customers upload their own profile picture.',
    icon: 'user-circle',
    is_core: false,
    available: true,
    enabled: true,
    status: 'active',
    unavailable_reason: '',
    error: null,
    has_settings: true,
    notice: null,
    requirements: [],
    ...overrides,
  };
}

async function render(module: ModuleInfo) {
  const store = useAppStore();

  store.bootstrap = {
    modules: [module],
    schema: { avatar: { sections: [{ id: 'general', label: 'General', description: '' }], fields: [field] } },
    settings: { avatar: { module: 'avatar', values: { max_file_size: '2048' } } },
  } as unknown as Bootstrap;

  const wrapper = mount(FeatureCard, { props: { module }, attachTo: document.body });

  await flushPromises();

  return wrapper;
}

const configure = () => document.querySelector<HTMLButtonElement>('[data-ag-action="configure-feature"]');
const dialog = () => document.querySelector('[role="dialog"]');

describe('FeatureCard', () => {
  beforeEach(() => {
    const portal = document.createElement('div');

    portal.setAttribute('data-ag-portal', '');
    document.body.appendChild(portal);
    setActivePinia(createPinia());
  });

  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('opens the settings dialog of an active feature', async () => {
    await render(moduleInfo());

    configure()!.click();
    await nextTick();

    expect(dialog()?.textContent).toContain('Maximum file size (KB)');
  });

  it('hides the settings of a feature that is off', async () => {
    await render(moduleInfo({ enabled: false, status: 'inactive' }));

    expect(configure()).toBeNull();
  });

  it('keeps the draft when the dialog closes', async () => {
    const wrapper = await render(moduleInfo());

    configure()!.click();
    await nextTick();

    const input = dialog()!.querySelector('input')!;

    input.value = '4096';
    input.dispatchEvent(new Event('input'));
    await nextTick();
    dialog()!.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    await nextTick();

    expect(dialog()).toBeNull();
    expect(wrapper.text()).toContain('Unsaved changes');
  });

  it('shows the notice of the module', async () => {
    const wrapper = await render(moduleInfo({ notice: { tone: 'info', message: 'Needs Joinotify and an active Joinotify account.' } }));

    expect(wrapper.find('[data-ag-component="admin-feature-notice"]').text()).toBe('Needs Joinotify and an active Joinotify account.');
  });

  it('offers to install a missing plugin from WordPress.org', async () => {
    const joinotify = { key: 'joinotify', label: 'Joinotify', active: false, installable: true, installed: false, url: 'https://wordpress.org/plugins/joinotify/' };
    const module = moduleInfo({ enabled: false, available: false, status: 'unavailable', unavailable_reason: 'Requires: Joinotify.', requirements: [joinotify] });
    const wrapper = await render(module);

    expect(wrapper.find('[data-ag-action="install-plugin"]').exists()).toBe(false);
    expect(wrapper.find('a[href="https://wordpress.org/plugins/joinotify/"]').exists()).toBe(true);

    useAppStore().bootstrap!.environment = { can_install_plugins: true, can_activate_plugins: true } as never;
    await nextTick();

    expect(wrapper.find('[data-ag-action="install-plugin"]').text()).toBe('Install Joinotify');
  });

  it('shows why an unavailable feature can not be turned on', async () => {
    const wrapper = await render(moduleInfo({ enabled: false, available: false, status: 'unavailable', unavailable_reason: 'Requires: Joinotify.' }));

    expect(wrapper.text()).toContain('Requires: Joinotify.');
    expect(wrapper.find('[role="switch"]').attributes('disabled')).toBeDefined();
  });
});
