import type { IconData, IconRef } from '@/shared/icons/types';

/** Settings field definition (Settings\Field::for_client()). */
export interface FieldDefinition {
  key: string;
  type: 'text' | 'textarea' | 'number' | 'toggle' | 'select' | 'multiselect' | 'color' | 'url' | 'email' | 'icon' | 'list' | 'repeater' | 'object' | 'secret' | 'copy';
  label: string;
  description: string;
  default: unknown;
  visibility: 'public' | 'private';
  required: boolean;
  pattern: string;
  placeholder: string;
  options: { value: string; label: string; badge?: string }[];
  fields: FieldDefinition[];
  section: string;
  depends_on: Record<string, unknown>;
  min: number | null;
  max: number | null;
  step: number | null;
  integer: boolean;
  max_items: number | null;
  item_label: string;
}

/** Settings of a module: values, and which `secret` fields have a saved value (never sent back). */
export interface ModuleSettings {
  module: string;
  values: Record<string, unknown>;
  secrets?: Record<string, boolean>;
}

export interface ModuleSchema {
  sections: { id: string; label: string; description: string }[];
  fields: FieldDefinition[];
}

export interface ModuleInfo {
  id: string;
  label: string;
  description: string;
  icon: string;
  is_core: boolean;
  available: boolean;
  enabled: boolean;
  status: 'active' | 'inactive' | 'unavailable' | 'error';
  unavailable_reason: string;
  error: string | null;
  has_settings: boolean;
  /** What the card says about the module's dependencies (Module_Interface::notice()). */
  notice: { tone: 'info' | 'warning'; message: string } | null;
  /** Plugins the module requires; `installable` ones can be installed from WordPress.org. */
  requirements: ModuleRequirement[];
}

export interface ModuleRequirement {
  key: string;
  label: string;
  active: boolean;
  installable: boolean;
  installed: boolean;
  /** WordPress.org page of an installable plugin. */
  url: string;
}

export interface LicenseNotice {
  code: string;
  message: string;
  link_text: string;
  link_url: string;
}

/** What became of the version 2 license key (activated on MDS automatically after the update). */
export interface LegacyLicense {
  status: 'activated' | 'refused' | 'failed' | 'pending';
  /** Server or transport message of the last attempt. */
  message: string;
  attempted_at: string | null;
  /** A failure that is still retried automatically. */
  retries: boolean;
}

export interface LicenseSummary {
  available: boolean;
  configured: boolean;
  status: string;
  active: boolean;
  has_key: boolean;
  key: string;
  domain: string;
  expires_at: string | null;
  checked_at: string | null;
  message: string;
  plan: string | null;
  renew_url: string;
  activations: { used: number | null; max: number | null };
  allows_updates: boolean;
  allows_downloads: boolean;
  notice: LicenseNotice | null;
  legacy: LegacyLicense | null;
}

export interface CustomIcon {
  id: number;
  name: string;
  kind: 'svg' | 'image';
  monochrome: boolean;
  ref: IconRef;
  data: IconData;
}

export interface Bootstrap {
  version: string;
  modules: ModuleInfo[];
  schema: Record<string, ModuleSchema>;
  settings: Record<string, ModuleSettings>;
  license: LicenseSummary;
  roles: { value: string; label: string }[];
  icons: CustomIcon[];
  section_types?: SectionType[];
  migration: { migrated_at: string; tabs: number; unmapped_icons: string[] } | null;
  environment: {
    woocommerce_version: string | null;
    my_account_url: string;
    can_update_plugins: boolean;
    can_install_plugins: boolean;
    can_activate_plugins: boolean;
    locale: string;
  };
}

export interface Tab {
  id: string;
  /** "heading": the title of a navigation group (the tabs after it belong to the group). */
  type: 'endpoint' | 'content' | 'link' | 'heading' | 'sections';
  label: string;
  icon: IconRef | [];
  enabled: boolean;
  native: boolean;
  /** Id of the active module that provides the endpoint (Subscriptions): edited like a WooCommerce tab. */
  module?: string;
  css_class: string;
  roles: string[];
  endpoint: string;
  url: string;
  new_tab: boolean;
  content: string;
  /** Blocks of a "sections" tab. */
  sections: SectionBlockDraft[];
  /** Id of the tab this one nests under (one-level submenu). */
  parent: string;
  /** Short label next to the tab ("New"). */
  badge: string;
  /** Counter source shown next to the tab. */
  count: string;
  /** Extra visibility rule. */
  condition: string;
  highlight: boolean;
  /** URL slug of a WooCommerce or module tab, saved in the WooCommerce settings (absent for the dashboard and other tabs). */
  slug?: string;
  legacy_icon?: string;
}

/** A block of a "sections" tab as the editor holds it. */
export interface SectionBlockDraft {
  id: string;
  /** A core block, or one an add-on offers (`section_types` of the bootstrap). */
  type: 'text' | 'cards' | 'faq' | 'cta' | 'links' | (string & {});
  title: string;
  content?: string;
  text?: string;
  label?: string;
  url?: string;
  items?: { icon?: IconRef | []; title?: string; text?: string; url?: string; question?: string; answer?: string; label?: string }[];
  /** Values of an add-on block, by field key. */
  values?: Record<string, unknown>;
}

/** A block an add-on offers to "sections" tabs (Ui\Section_Types). */
export interface SectionType {
  type: string;
  label: string;
  fields: FieldDefinition[];
}

export interface Endpoint {
  key: string;
  label: string;
  slug: string;
  native: boolean;
  /** Module that brings the endpoint to the navigation (empty for none). */
  module?: string;
}

export interface TabsPayload {
  tabs: Tab[];
  endpoints: Endpoint[];
  icons: Record<string, IconData>;
  count_sources: { value: string; label: string }[];
  conditions: { value: string; label: string }[];
}

export interface VersionRow {
  version: string;
  channel: string;
  published_at: string | null;
  requires: string | null;
  requires_php: string | null;
  size: number | null;
  is_latest: boolean;
  is_installed: boolean;
}

export interface UpdateCheck {
  current_version: string;
  latest_version: string | null;
  update_available: boolean;
  package_available: boolean;
  update_url: string | null;
  notice: LicenseNotice | null;
  /** What the plugin row link shows below the row (Admin\Plugin_Row::outcome()). */
  outcome?: UpdateCheckOutcome;
}

export interface UpdateCheckOutcome {
  result: 'available' | 'current' | 'unlicensed' | 'error';
  type: 'info' | 'warning' | 'error';
  message: string;
  action: { url: string; label: string; update: boolean } | null;
}

export interface StatusRow {
  label: string;
  value: string;
  status: 'ok' | 'warning' | 'error';
}

export interface ImportReport {
  imported: string[];
  errors: Record<string, unknown>;
}

/** A saved version of the appearance (GET /admin/appearance/history). */
export interface AppearanceVersion {
  id: string;
  date: { iso: string; formatted: string };
  user: string;
  preset: string;
  /** Number of token and component overrides. */
  changes: number;
  current: boolean;
}
