import { markRaw } from 'vue';
import type { Component } from 'vue';
import { defineKinetixLazy } from '@/composables/kinetixLazy';
import type { KinetixLazyComponent } from '@/composables/kinetixLazy';

/**
 * Field types of the app's own. The server side is a `Field` subclass whose
 * `getType()` names the type (and whose `clientFieldConfig()` may send it
 * settings, as `fieldConfig`); the browser side is registered here, once, from
 * the app's entry file:
 *
 *     // resources/js/app.ts
 *     import { registerKinetixFormField } from '@/components/kinetix/Form/kinetixFormFieldRegistry';
 *
 *     registerKinetixFormField('location', {
 *         loader: () => import('@/components/LocationField.vue'),
 *     });
 *
 * The component gets the field's value as `value` and emits `update:value`
 * with the new one, like every Kinetix control. By default it also gets `id`
 * (what the field's label points to), `config` (the field's `fieldConfig`) and
 * `disabled`; `props` replaces those. A type Kinetix already has keeps its
 * own component.
 */
export interface KinetixCustomFormField {
    /** The component, bundled with the form. */
    component?: Component;
    /** Or a loader: the component downloads the first time a form shows it. */
    loader?: () => Promise<Component | { default: Component }>;
    /**
     * The component's props, from the field's schema entry, the form's
     * values (to read sibling fields) and the id its label points to.
     */
    props?: (
        field: Record<string, any>,
        values: Record<string, any>,
        id: string,
    ) => Record<string, unknown>;
}

export interface KinetixRegisteredFormField {
    component: Component | KinetixLazyComponent;
    props?: KinetixCustomFormField['props'];
}

const fields = new Map<string, KinetixRegisteredFormField>();

export function registerKinetixFormField(
    type: string,
    field: KinetixCustomFormField,
): void {
    const component = field.loader
        ? defineKinetixLazy(field.loader)
        : field.component
          ? markRaw(field.component)
          : null;

    if (component === null) {
        throw new Error(
            `registerKinetixFormField('${type}'): give a component or a loader.`,
        );
    }

    fields.set(type, { component, props: field.props });
}

/** The app's field registered for `type`, if any. */
export function kinetixCustomFormField(
    type: string,
): KinetixRegisteredFormField | undefined {
    return fields.get(type);
}

/** For tests: forget every registered field. */
export function clearKinetixFormFields(): void {
    fields.clear();
}
