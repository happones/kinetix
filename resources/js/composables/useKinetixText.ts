import { computed, inject, provide } from 'vue';
import type { ComputedRef, InjectionKey } from 'vue';
import { useI18n } from 'vue-i18n';

/**
 * Texts to use in place of Kinetix's, by the key they have in
 * `lang/{locale}/kinetix.php`: `{ token_name_placeholder: 'e.g. ERP' }`.
 * `{named}` placeholders work as in the original.
 */
export type KinetixLabels = Record<string, string | null | undefined>;

const LABELS: InjectionKey<ComputedRef<KinetixLabels>> =
    Symbol('kinetix-labels');

/**
 * `t()` for a component whose texts one use can change through its `labels`
 * prop. The labels reach the components inside it too, and the nearest ones
 * win: `<KinetixDevelopers :labels>` also words its token manager.
 *
 * To change a text in the whole app, see docs/wording.md.
 */
export function useKinetixText(own?: () => KinetixLabels | null | undefined): {
    t: (key: string, named?: Record<string, unknown>) => string;
} {
    const { t: translate } = useI18n();
    const outer = inject(LABELS, null);
    let labels = outer;

    if (own) {
        labels = computed(() => {
            const mine = Object.entries(own() ?? {}).filter(
                ([, text]) => typeof text === 'string',
            );

            return { ...outer?.value, ...Object.fromEntries(mine) };
        });
        provide(LABELS, labels);
    }

    function t(key: string, named: Record<string, unknown> = {}): string {
        const text = labels?.value[key.replace(/^kinetix\./, '')];

        if (typeof text !== 'string') {
            return translate(key, named);
        }

        return text.replace(/\{(\w+)\}/g, (placeholder, name: string) =>
            name in named ? String(named[name]) : placeholder,
        );
    }

    return { t };
}
