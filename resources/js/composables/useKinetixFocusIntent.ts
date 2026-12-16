import { onBeforeUnmount, onMounted } from 'vue';

const NAVIGATION_KEY = /^(Tab|Arrow\w+|Home|End)$/;

/** One listener for every hint on the page, removed with the last of them. */
let users = 0;
let lastKey = '';

const onKeydown = (event: KeyboardEvent): void => {
    lastKey = event.key;
};

/**
 * Tells focus the person moved (Tab, arrows) from focus the page moved. A
 * dialog or a date picker opened with Enter focuses its first button, and the
 * browser calls that `:focus-visible` too, so a hint that only checked that
 * would pop up over every dialog.
 */
export function useKinetixFocusIntent(): { movedByKeyboard: () => boolean } {
    onMounted(() => {
        if (users++ === 0) {
            window.addEventListener('keydown', onKeydown, true);
        }
    });

    onBeforeUnmount(() => {
        if (--users === 0) {
            window.removeEventListener('keydown', onKeydown, true);
            lastKey = '';
        }
    });

    return { movedByKeyboard: () => NAVIGATION_KEY.test(lastKey) };
}
