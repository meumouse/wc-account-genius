/**
 * Title of a native view section: the one a plugin set through the view manifest
 * (`View_Manifest::set_props( id, array( 'title' => … ) )`), or the view's own.
 */
export function sectionTitle(props: Record<string, unknown>, fallback: string): string {
  return typeof props.title === 'string' && props.title !== '' ? props.title : fallback;
}
