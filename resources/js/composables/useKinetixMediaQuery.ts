import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';

/**
 * Whether a media query matches, kept up to date. False on the server and until
 * mounted, so the first client render agrees with the server's.
 */
export function useKinetixMediaQuery(query: string): Readonly<Ref<boolean>> {
    const matches = ref(false);
    let media: MediaQueryList | null = null;

    const update = (): void => {
        matches.value = media?.matches ?? false;
    };

    onMounted(() => {
        media = window.matchMedia?.(query) ?? null;
        media?.addEventListener?.('change', update);
        update();
    });

    onBeforeUnmount(() => media?.removeEventListener?.('change', update));

    return matches;
}
