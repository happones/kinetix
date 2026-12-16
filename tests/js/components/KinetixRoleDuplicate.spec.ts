import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { createI18n } from 'vue-i18n';

const load = vi.fn();
const save = vi.fn().mockResolvedValue({});
const remove = vi.fn().mockResolvedValue({});
const features = ref<any[]>([]);
const roles = ref<any[]>([]);
const loading = ref(false);

vi.mock('@/composables/useKinetixRoles', () => ({
    useKinetixRoles: () => ({ features, roles, loading, load, save, remove }),
}));

const page: { props: Record<string, unknown> } = { props: {} };

vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<typeof import('@inertiajs/vue3')>()),
    usePage: () => page,
}));

const toastError = vi.fn();

vi.mock('vue-sonner', () => ({
    toast: {
        success: vi.fn(),
        error: (...args: unknown[]) => toastError(...args),
    },
}));

import KinetixRoleManager from '@/components/KinetixRoleManager.vue';
import KinetixRoleMatrix from '@/components/KinetixRoleMatrix.vue';
import KinetixRolesOverview from '@/components/KinetixRolesOverview.vue';
import { copyRole } from '@/composables/kinetixRoleCopy';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                create_role: 'New role',
                cancel: 'Cancel',
                save: 'Save',
                edit: 'Edit',
                delete: 'Delete',
                duplicate: 'Duplicate',
                save_failed: 'Could not save',
                role_name: 'Role name',
                role_duplicate_named: 'Duplicate {name}',
                role_edit_named: 'Edit {name}',
                role_delete_named: 'Delete {name}',
                role_copy_name: '{name} (copy)',
                role_copy_name_numbered: '{name} (copy {number})',
                role_duplicate_omitted:
                    "{count} permission was left out: you can't grant it. | {count} permissions were left out: you can't grant them.",
            },
        },
    },
});

// The viewer may grant patients.* but not billing.view (the catalog says so).
const CATALOG = [
    {
        name: 'patients',
        label: 'Patients',
        abilities: [
            {
                key: 'view',
                label: 'View',
                permission: 'patients.view',
                grantable: true,
            },
            {
                key: 'update',
                label: 'Update',
                permission: 'patients.update',
                grantable: true,
            },
        ],
    },
    {
        name: 'billing',
        label: 'Billing',
        abilities: [
            {
                key: 'view',
                label: 'View',
                permission: 'billing.view',
                grantable: false,
            },
        ],
    },
];

const SUPERVISOR = {
    id: 7,
    name: 'supervisor',
    label: 'Supervisor',
    isGlobal: true,
    permissions: ['patients.view', 'patients.update', 'billing.view'],
    usersCount: 4,
};

const mountWith = (component: any, props: Record<string, unknown> = {}) =>
    mount(component, {
        attachTo: document.body,
        props,
        global: { plugins: [i18n] },
    });

const nameInput = () =>
    document.body.querySelector<HTMLInputElement>('#kx-role-matrix-name');

async function submitEditor(w: { vm: { $nextTick: () => Promise<void> } }) {
    document.body
        .querySelector<HTMLFormElement>('form')!
        .dispatchEvent(new Event('submit', { cancelable: true }));
    await w.vm.$nextTick();
}

describe('copyRole', () => {
    const nameFor = (n: number) =>
        n === 1 ? 'Supervisor (copy)' : `Supervisor (copy ${n})`;

    it('copies what the viewer may grant and counts what it leaves out', () => {
        const copy = copyRole(
            {
                ...SUPERVISOR,
                permissions: [...SUPERVISOR.permissions, 'gone.view'],
            },
            CATALOG,
            [],
            nameFor,
        );

        expect(copy.role).toEqual({
            id: null,
            name: 'Supervisor (copy)',
            permissions: ['patients.view', 'patients.update'],
        });
        // billing.view is held back; gone.view left the catalog and isn't counted.
        expect(copy.omitted).toBe(1);
    });

    it('treats an ability without the flag as grantable', () => {
        const copy = copyRole(
            { id: 1, name: 'a', permissions: ['x.view'] },
            [
                {
                    name: 'x',
                    label: 'X',
                    abilities: [
                        { key: 'view', label: 'View', permission: 'x.view' },
                    ],
                },
            ],
            [],
            nameFor,
        );

        expect(copy.role.permissions).toEqual(['x.view']);
        expect(copy.omitted).toBe(0);
    });

    it('numbers the name until no visible role has it', () => {
        const copy = copyRole(
            SUPERVISOR,
            CATALOG,
            [
                { id: 1, name: 'supervisor (COPY)', permissions: [] },
                { id: 2, name: 'Supervisor (copy 2)', permissions: [] },
            ],
            nameFor,
        );

        expect(copy.role.name).toBe('Supervisor (copy 3)');
    });
});

describe('Duplicate a role', () => {
    beforeEach(() => {
        features.value = CATALOG;
        roles.value = [
            SUPERVISOR,
            {
                id: 9,
                name: 'super-admin',
                isGlobal: true,
                isSuperAdmin: true,
                permissions: [],
                usersCount: 1,
            },
        ];
        save.mockReset().mockResolvedValue({});
        toastError.mockClear();
        page.props = {};
        document.body.innerHTML = '';
    });

    it('starts a new role from a global one, without what the viewer cannot grant', async () => {
        const w = mountWith(KinetixRolesOverview);

        // A global role isn't editable by this viewer, but it can be duplicated.
        expect(w.find('[aria-label="Edit Supervisor"]').exists()).toBe(false);
        await w.get('[aria-label="Duplicate Supervisor"]').trigger('click');
        await w.vm.$nextTick();

        expect(document.body.textContent).toContain('New role');
        expect(nameInput()?.value).toBe('Supervisor (copy)');
        expect(
            document.body.querySelector('[data-test="role-duplicate-omitted"]')
                ?.textContent,
        ).toContain("1 permission was left out: you can't grant it.");

        await submitEditor(w);

        expect(save).toHaveBeenCalledWith({
            id: null,
            name: 'Supervisor (copy)',
            permissions: ['patients.view', 'patients.update'],
        });
        w.unmount();
    });

    it('offers no duplicate on the super-admin role', () => {
        const w = mountWith(KinetixRolesOverview);

        expect(w.findAll('[data-test="role-duplicate"]')).toHaveLength(1);
        expect(w.find('[aria-label="Duplicate Super admin"]').exists()).toBe(
            false,
        );
        w.unmount();
    });

    it('can be turned off', () => {
        const w = mountWith(KinetixRolesOverview, { duplicable: false });

        expect(w.find('[data-test="role-duplicate"]').exists()).toBe(false);
        w.unmount();
    });

    it('drops the omitted note when the editor opens for something else', async () => {
        const w = mountWith(KinetixRolesOverview);

        await w.get('[aria-label="Duplicate Supervisor"]').trigger('click');
        await w.vm.$nextTick();
        expect(
            document.body.querySelector('[data-test="role-duplicate-omitted"]'),
        ).not.toBeNull();

        (
            [...document.body.querySelectorAll('button')].find(
                (button) => button.textContent?.trim() === 'Cancel',
            ) as HTMLElement
        ).click();
        await w.vm.$nextTick();
        await w
            .findAll('button')
            .find((b) => b.text().includes('New role'))!
            .trigger('click');
        await w.vm.$nextTick();

        expect(nameInput()?.value).toBe('');
        expect(
            document.body.querySelector('[data-test="role-duplicate-omitted"]'),
        ).toBeNull();
        w.unmount();
    });

    it('is offered by the role matrix too', async () => {
        const w = mountWith(KinetixRoleMatrix);

        await w.get('[aria-label="Duplicate Supervisor"]').trigger('click');
        await w.vm.$nextTick();

        expect(nameInput()?.value).toBe('Supervisor (copy)');
        w.unmount();
    });

    it('is offered by the role manager too, in its inline form', async () => {
        const w = mountWith(KinetixRoleManager);

        // Global for this viewer: no edit, but a copy can start from it.
        expect(w.find('[aria-label="Edit Supervisor"]').exists()).toBe(false);
        await w.get('[aria-label="Duplicate Supervisor"]').trigger('click');

        expect(
            w.get<HTMLInputElement>('input[type="text"]').element.value,
        ).toBe('Supervisor (copy)');
        expect(w.get('[data-test="role-duplicate-omitted"]').text()).toContain(
            '1 permission was left out',
        );

        await w
            .findAll('button')
            .find((b) => b.text() === 'Save')!
            .trigger('click');

        expect(save).toHaveBeenCalledWith({
            id: null,
            name: 'Supervisor (copy)',
            permissions: ['patients.view', 'patients.update'],
        });
        w.unmount();
    });

    it('the role manager can turn it off, and never touches the super-admin role', () => {
        page.props.kinetix_permissions = {
            enabled: true,
            permissions: [],
            roles: [],
            isSuperAdmin: true,
        };
        const w = mountWith(KinetixRoleManager, { duplicable: false });

        expect(w.find('[data-test="role-duplicate"]').exists()).toBe(false);
        // A super-admin edits the global role, but not the protected one.
        expect(w.findAll('[aria-label^="Edit "]')).toHaveLength(1);
        expect(w.find('[aria-label="Edit Supervisor"]').exists()).toBe(true);
        w.unmount();
    });

    it("shows the server's reason when saving is refused", async () => {
        save.mockRejectedValue(
            Object.assign(
                new Error('A role named "Supervisor (copy)" already exists.'),
                { status: 422 },
            ),
        );
        const w = mountWith(KinetixRolesOverview);

        await w.get('[aria-label="Duplicate Supervisor"]').trigger('click');
        await w.vm.$nextTick();
        await submitEditor(w);
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(toastError).toHaveBeenCalledWith(
            'A role named "Supervisor (copy)" already exists.',
        );
        w.unmount();
    });

    it('keeps the generic message for anything the server does not explain', async () => {
        save.mockRejectedValue(
            Object.assign(new Error('HTTP error! status: 500'), {
                status: 500,
            }),
        );
        const w = mountWith(KinetixRolesOverview);

        await w.get('[aria-label="Duplicate Supervisor"]').trigger('click');
        await w.vm.$nextTick();
        await submitEditor(w);
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(toastError).toHaveBeenCalledWith('Could not save');
        w.unmount();
    });
});
