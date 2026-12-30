import { inject, onBeforeUnmount, onMounted, provide, shallowRef } from 'vue';
import type { Ref, ShallowRef } from 'vue';

/** What a guided wizard hands to the page that frames it. */
export interface KinetixSetupPageControls {
    canGoBack: boolean;
    busy: boolean;
    /** 0–100, or null when the wizard shows no progress. */
    progress: number | null;
    /** "Step 2 of 4", for assistive technology only. */
    progressText: string;
    back: () => void;
}

export interface KinetixSetupPageHost {
    /** The page's root element: focus inside it is the wizard's to move. */
    element: Readonly<Ref<HTMLElement | null>>;
    controls: ShallowRef<KinetixSetupPageControls | null>;
}

const KEY = 'kinetixSetupPage';

/** Called by <KinetixSetupPage>: offers its header to the wizard inside. */
export function provideKinetixSetupPage(
    element: Readonly<Ref<HTMLElement | null>>,
): KinetixSetupPageHost['controls'] {
    const controls = shallowRef<KinetixSetupPageControls | null>(null);

    provide<KinetixSetupPageHost>(KEY, { element, controls });

    return controls;
}

/**
 * Called by the guided wizard: puts its back arrow and progress in the header
 * of the page around it, however deep it sits (a form may be in between).
 * Null outside a setup page, where the wizard draws them itself.
 *
 * `controls` is a reactive object, attached once mounted: the page renders
 * before the wizard does, so a server-rendered header can't know them yet.
 */
export function useKinetixSetupPage(
    controls: KinetixSetupPageControls,
): KinetixSetupPageHost | null {
    const page = inject<KinetixSetupPageHost | null>(KEY, null);

    if (page) {
        onMounted(() => {
            page.controls.value = controls;
        });

        onBeforeUnmount(() => {
            if (page.controls.value === controls) {
                page.controls.value = null;
            }
        });
    }

    return page;
}
