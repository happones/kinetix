import { nextTick, onBeforeUnmount, useId, watch } from 'vue';

/**
 * Tab stops inside a dialog. Negative `tabindex` is excluded so the dialog panel
 * itself (which carries `tabindex="-1"` as a focus fallback) is never a stop.
 */
export const FOCUSABLE_SELECTOR = [
    'a[href]',
    'area[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'summary',
    'iframe',
    'audio[controls]',
    'video[controls]',
    '[contenteditable]:not([contenteditable="false"])',
    '[tabindex]:not([tabindex^="-"])',
].join(',');

/**
 * Where focus belongs once `element` leaves the page while holding it (a
 * dismissed alert, a removed row): the next tab stop after it, else the last
 * one before it. Without this, focus falls to `<body>` and a keyboard user
 * starts over from the top of the page.
 */
export function focusableNear(element: Element): HTMLElement | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const stops = Array.from(
        document.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR),
    ).filter(
        (stop) =>
            !element.contains(stop) &&
            stop.closest('[hidden], [inert], [aria-hidden="true"]') === null,
    );

    const after = stops.find(
        (stop) =>
            (element.compareDocumentPosition(stop) &
                Node.DOCUMENT_POSITION_FOLLOWING) !==
            0,
    );

    return (
        after ??
        stops
            .filter(
                (stop) =>
                    (element.compareDocumentPosition(stop) &
                        Node.DOCUMENT_POSITION_PRECEDING) !==
                    0,
            )
            .pop() ??
        null
    );
}

/** Where reka-ui puts a popover, a select's list or a menu: outside the dialog. */
const FLOATING = '[data-reka-popper-content-wrapper]';

/**
 * Whether a popover, a list or a menu is open over the dialog. Escape is for
 * it then, not for the dialog, which would take a form half filled with it.
 */
export function hasOpenFloatingLayer(): boolean {
    return (
        typeof document !== 'undefined' &&
        document.querySelector(`${FLOATING} [data-state="open"]`) !== null
    );
}

export interface UseKinetixFocusTrapOptions {
    /** Reactive getter for whether the dialog is open. */
    active: () => boolean;
    /** The dialog panel element — the boundary Tab must not escape. */
    container: () => HTMLElement | null;
    /**
     * Frames to wait for the panel to appear. Hand-rolled dialogs teleport only
     * after `onMounted` flips their `isMounted` flag, so the element does not
     * exist on the tick the trap engages.
     */
    maxTicks?: number;
}

export interface UseKinetixFocusTrap {
    /** Put on the dialog heading and in the dialog's `aria-labelledby`. */
    headingId: string;
    /** The current Tab stops inside the panel, in DOM order. */
    focusables: () => HTMLElement[];
}

/**
 * Modal focus management for the hand-rolled `Teleport` dialogs (ConfirmModal,
 * Sheet): moves focus into the panel when it opens, keeps Tab/Shift+Tab cycling
 * inside it so background content is unreachable, and restores focus to the
 * element that opened it on close. Listeners are attached only while open and
 * always removed on unmount.
 *
 * Escape handling stays with each dialog — only it knows whether dismissal is
 * currently allowed (e.g. ConfirmModal refuses while `processing`).
 */
export function useKinetixFocusTrap(
    options: UseKinetixFocusTrapOptions,
): UseKinetixFocusTrap {
    const headingId = `kinetix-dialog-${useId()}`;
    const maxTicks = options.maxTicks ?? 5;

    let restoreTo: HTMLElement | null = null;
    let listening = false;

    const focusables = (): HTMLElement[] => {
        const root = options.container();

        if (!root) {
            return [];
        }

        return Array.from(
            root.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR),
        );
    };

    const onKeydown = (event: KeyboardEvent): void => {
        if (event.key !== 'Tab') {
            return;
        }

        const root = options.container();

        if (!root) {
            return;
        }

        const current = document.activeElement as HTMLElement | null;

        // A popover opened from the dialog moves its own focus.
        if (current?.closest(FLOATING)) {
            return;
        }

        const stops = focusables();

        if (stops.length === 0) {
            event.preventDefault();
            root.focus();

            return;
        }

        const first = stops[0];
        const last = stops[stops.length - 1];

        if (!current || !root.contains(current)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();

            return;
        }

        if (event.shiftKey && current === first) {
            event.preventDefault();
            last.focus();

            return;
        }

        if (!event.shiftKey && current === last) {
            event.preventDefault();
            first.focus();
        }
    };

    const focusPanel = async (): Promise<void> => {
        for (let tick = 0; tick < maxTicks; tick++) {
            await nextTick();

            if (!options.active()) {
                return;
            }

            const root = options.container();

            if (root) {
                // An `autofocus` field (a search box) is where the reader
                // starts; otherwise the first focusable element.
                (
                    root.querySelector<HTMLElement>('[autofocus]') ??
                    focusables()[0] ??
                    root
                ).focus();

                return;
            }
        }
    };

    const engage = (): void => {
        if (listening) {
            return;
        }

        const active = document.activeElement as HTMLElement | null;
        restoreTo = active && active !== document.body ? active : null;

        window.addEventListener('keydown', onKeydown, true);
        listening = true;

        void focusPanel();
    };

    const release = (): void => {
        if (!listening) {
            return;
        }

        window.removeEventListener('keydown', onKeydown, true);
        listening = false;

        const target = restoreTo;
        restoreTo = null;

        if (target?.isConnected) {
            target.focus();
        }
    };

    watch(
        options.active,
        (isActive) => {
            if (typeof window === 'undefined') {
                return;
            }

            if (isActive) {
                engage();

                return;
            }

            release();
        },
        { immediate: true },
    );

    onBeforeUnmount(release);

    return { headingId, focusables };
}
