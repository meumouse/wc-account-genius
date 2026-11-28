import { shallowReactive, type Component } from 'vue';
import TextField from './fields/TextField.vue';
import TextareaField from './fields/TextareaField.vue';
import NumberField from './fields/NumberField.vue';
import ToggleField from './fields/ToggleField.vue';
import SelectField from './fields/SelectField.vue';
import MultiselectField from './fields/MultiselectField.vue';
import ColorField from './fields/ColorField.vue';
import IconField from './fields/IconField.vue';
import ListField from './fields/ListField.vue';
import RepeaterField from './fields/RepeaterField.vue';
import ObjectField from './fields/ObjectField.vue';
import SecretField from './fields/SecretField.vue';
import CopyField from './fields/CopyField.vue';

/**
 * Component of each settings field type. Add-ons register their own types through
 * `window.accountGeniusAdminApi.registerFieldComponent()`.
 */
const components = shallowReactive<Record<string, Component>>({
  text: TextField,
  url: TextField,
  email: TextField,
  textarea: TextareaField,
  number: NumberField,
  toggle: ToggleField,
  select: SelectField,
  multiselect: MultiselectField,
  color: ColorField,
  icon: IconField,
  list: ListField,
  repeater: RepeaterField,
  object: ObjectField,
  secret: SecretField,
  copy: CopyField,
});

export function fieldComponent(type: string): Component {
  return components[type] ?? TextField;
}

export function registerFieldComponent(type: string, component: Component): void {
  components[type] = component;
}
