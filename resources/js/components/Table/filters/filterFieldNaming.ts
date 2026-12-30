/**
 * The id of a filter's visible title, derived from the id of its control (or
 * of its group of controls).
 */
export const filterTitleId = (id: string): string => `${id}-title`;

/**
 * What a control that is a button showing its value (a calendar, a searchable
 * select) needs to be named by its filter's title. A `<label for>` alone
 * replaces the button's text, so a screen reader would say "Due on" and never
 * the date: the name is the title followed by the button itself.
 */
export function filterButtonNaming(id?: string): Record<string, string> {
    return id ? { id, 'aria-labelledby': `${filterTitleId(id)} ${id}` } : {};
}
