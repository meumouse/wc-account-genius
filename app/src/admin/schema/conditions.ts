import type { FieldDefinition } from '../types';

/**
 * Whether a field's `depends_on` rules pass: every key must equal the expected value (or be one of
 * the values when an array is given).
 */
export function isVisible(field: FieldDefinition, values: Record<string, unknown>): boolean {
  const rules = field.depends_on ?? {};

  return Object.entries(Array.isArray(rules) ? {} : rules).every(([key, expected]) =>
    Array.isArray(expected) ? expected.includes(values[key]) : values[key] === expected,
  );
}

/** Empty value of a field type, used for new repeater rows. */
export function emptyValue(field: FieldDefinition): unknown {
  switch (field.type) {
    case 'number':
      return field.default ?? 0;
    case 'toggle':
      return field.default ?? false;
    case 'multiselect':
    case 'list':
    case 'repeater':
    case 'icon':
      return [];
    case 'object':
      return Object.fromEntries(field.fields.map((child) => [child.key, emptyValue(child)]));
    default:
      return field.default ?? '';
  }
}
