/**
 * Design tokens on the client: the shapes of the appearance payload (Appearance\Appearance_Service
 * ::for_client()) and helpers to apply variables live (editor preview).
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
  properties: ComponentProperty[];
}

export interface LayoutOption {
  key: string;
  type: 'select' | 'toggle' | 'length' | 'media' | 'widgets';
  label: string;
  default: unknown;
  options: Record<string, string> | [];
}

export interface AppearanceValues {
  preset: string;
  tokens: Record<string, string>;
  tokens_dark: Record<string, string>;
  components: Record<string, string>;
  layout: Record<string, unknown>;
}

export interface AppearancePayload {
  groups: Record<string, string>;
  tokens: TokenDefinition[];
  components: ComponentDefinition[];
  layout: LayoutOption[];
  values: AppearanceValues;
  variables: { light: Record<string, string>; dark: Record<string, string> };
}

/** Options of a select-like definition as a list. */
export function optionList(options: Record<string, string> | []): { value: string; label: string }[] {
  return Array.isArray(options) ? [] : Object.entries(options).map(([value, label]) => ({ value, label }));
}

/**
 * Resolve a value the way Appearance\Css_Compiler does: references become var() of the token.
 */
export function cssValue(value: string, tokens: TokenDefinition[], shadows: Record<string, string> = {}, fonts: Record<string, string> = {}): string {
  const reference = value.match(/^\{([a-z0-9.-]+)\}$/);

  if (reference) {
    const token = tokens.find((item) => item.key === reference[1]);

    return token ? `var(${token.var})` : value;
  }

  return shadows[value] ?? fonts[value] ?? value;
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
