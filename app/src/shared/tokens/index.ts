/**
 * Design tokens on the client: the shapes of the appearance payload (Appearance\Appearance_Service
 * ::for_client()), the stylesheet compiler of the live preview and helpers to apply variables.
 */
export type TokenType = 'color' | 'length' | 'select' | 'font' | 'shadow' | 'number';

export interface TokenDefinition {
  key: string;
  var: string;
  type: TokenType;
  group: string;
  label: string;
  default: string;
  dark: string | null;
  options: Record<string, string> | [];
}

export interface ComponentProperty {
  key: string;
  var: string;
  type: TokenType;
  label: string;
  default: string;
  options: Record<string, string> | [];
}

export interface ComponentDefinition {
  id: string;
  label: string;
  /** `data-ag-component` names the component styles. */
  targets: string[];
  properties: ComponentProperty[];
}

export interface LayoutOption {
  key: string;
  type: 'select' | 'toggle' | 'length' | 'media' | 'text' | 'url' | 'widgets' | 'sizes' | 'menu_items';
  label: string;
  default: unknown;
  options: Record<string, string> | [];
  /** Group of the layout editor (Layout_Schema::groups()). */
  group?: string;
}

export interface AppearanceValues {
  preset: string;
  tokens: Record<string, string>;
  tokens_dark: Record<string, string>;
  components: Record<string, string>;
  layout: Record<string, unknown>;
}

export interface Preset {
  id: string;
  label: string;
  description: string;
  swatches: string[];
  values: Omit<AppearanceValues, 'preset'>;
}

/** CSS of the shadow and font presets (Token_Schema::SHADOWS, Token_Schema::FONTS). */
export interface CssPresets {
  shadow: Record<string, string>;
  font: Record<string, string>;
}

export interface AppearancePayload {
  groups: Record<string, string>;
  tokens: TokenDefinition[];
  components: ComponentDefinition[];
  layout: LayoutOption[];
  /** Layout editor groups: id => label. */
  layout_groups?: Record<string, string>;
  presets: Preset[];
  css: CssPresets;
  values: AppearanceValues;
  variables: { light: Record<string, string>; dark: Record<string, string> };
  preview: { url: string; selector: string };
  /** The site's brand, which empty brand options fall back to (Appearance\Site_Brand). */
  site?: SiteBrand;
}

/** Title, tagline, logo and icon from the WordPress settings, and the screens that edit them. */
export interface SiteBrand {
  name: string;
  tagline: string;
  logo: string;
  logo_id: number;
  icon: string;
  links: { general: string; identity: string };
}

/** Options of a select-like definition as a list. */
export function optionList(options: Record<string, string> | []): { value: string; label: string }[] {
  return Array.isArray(options) ? [] : Object.entries(options).map(([value, label]) => ({ value, label }));
}

/** The token a "{token.key}" reference points at. */
export function referenceKey(value: string): string | null {
  return value.match(/^\{([a-z0-9.-]+)\}$/)?.[1] ?? null;
}

/**
 * Resolve a value the way Appearance\Css_Compiler does: references become var() of the token, presets
 * their CSS.
 */
export function cssValue(value: string, tokens: TokenDefinition[], shadows: Record<string, string> = {}, fonts: Record<string, string> = {}, type: TokenType | '' = ''): string {
  const reference = referenceKey(value);

  if (reference) {
    const token = tokens.find((item) => item.key === reference);

    return token ? `var(${token.var})` : value;
  }

  if (type === 'shadow' || (type === '' && value in shadows)) {
    return shadows[value] ?? value;
  }

  if (type === 'font' || (type === '' && value in fonts)) {
    return fonts[value] ?? value;
  }

  return value;
}

type Schema = Pick<AppearancePayload, 'tokens' | 'components' | 'css'>;

/**
 * Every variable with its resolved value, as Appearance\Css_Compiler::variables() computes it.
 *
 * @param schema Tokens, components and preset CSS.
 * @param values Appearance values (overrides).
 */
export function compileVariables(schema: Schema, values: Omit<AppearanceValues, 'preset' | 'layout'>): { light: Record<string, string>; dark: Record<string, string> } {
  const byKey = new Map(schema.tokens.map((token) => [token.key, token]));
  const light: Record<string, string> = {};
  const dark: Record<string, string> = {};

  const resolve = (definition: { type: TokenType; default: string }, value: string) => {
    const reference = referenceKey(value);

    if (reference) {
      const target = byKey.get(reference);

      return target ? `var(${target.var})` : definition.default;
    }

    return cssValue(value, [], schema.css.shadow, schema.css.font, definition.type);
  };

  for (const token of schema.tokens) {
    light[token.var] = resolve(token, values.tokens[token.key] ?? token.default);

    if (token.dark !== null) {
      dark[token.var] = resolve(token, values.tokens_dark[token.key] ?? token.dark);
    }
  }

  for (const component of schema.components) {
    for (const property of component.properties) {
      light[property.var] = resolve(property, values.components[`${component.id}.${property.key}`] ?? property.default);
    }
  }

  return { light, dark };
}

/** Declaration block; characters that could end the declaration or the rule are stripped. */
function declarations(variables: Record<string, string>): string {
  return Object.entries(variables)
    .map(([name, value]) => `${name}:${value.replace(/[;{}<>]/g, '')};`)
    .join('');
}

/**
 * The stylesheet of an appearance for a scope selector, identical to Appearance\Css_Compiler::compile().
 *
 * @param schema Tokens, components and preset CSS.
 * @param values Appearance values.
 * @param selector Scope selector, e.g. "#ag-customer".
 */
export function compileCss(schema: Schema, values: Omit<AppearanceValues, 'preset' | 'layout'>, selector: string): string {
  const variables = compileVariables(schema, values);
  const dark = declarations(variables.dark);

  return `${selector}{${declarations(variables.light)}}${selector}[data-ag-theme="dark"]{${dark}}@media (prefers-color-scheme:dark){${selector}[data-ag-theme="auto"]{${dark}}}`;
}

/**
 * The literal value behind a value: references are followed to the token's own value (stored or
 * default), so editors can show the color a property ends up with.
 *
 * @param value Value or reference.
 * @param tokens Token definitions.
 * @param overrides Stored token values.
 * @param dark Follow the dark values.
 */
export function literalValue(value: string, tokens: TokenDefinition[], overrides: Record<string, string>, dark = false): string {
  let current = value;

  for (let depth = 0; depth < 8; depth++) {
    const reference = referenceKey(current);
    const token = reference ? tokens.find((item) => item.key === reference) : undefined;

    if (!token) {
      return current;
    }

    current = overrides[token.key] ?? (dark && token.dark !== null ? token.dark : token.default);
  }

  return current;
}

/** Set CSS variables on an element (live preview); null values remove the override. */
export function applyVariables(element: HTMLElement, variables: Record<string, string | null>): void {
  for (const [name, value] of Object.entries(variables)) {
    if (value === null) {
      element.style.removeProperty(name);
    } else {
      element.style.setProperty(name, value);
    }
  }
}
