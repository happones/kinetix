import { describe, expect, it } from 'vitest';
import { nextTick, ref } from 'vue';
import { useKinetixColumnVisibility } from '@/composables/useKinetixColumnVisibility';

const col = (name: string, hiddenByDefault = false) =>
    ({
        name,
        label: name,
        isToggledHiddenByDefault: hiddenByDefault,
    }) as any;

describe('useKinetixColumnVisibility', () => {
    it('seeds visibility from isToggledHiddenByDefault', () => {
        const { columnsToRender, isColumnVisible } = useKinetixColumnVisibility(
            () => [col('a'), col('b', true), col('c')],
        );

        expect(isColumnVisible('a')).toBe(true);
        expect(isColumnVisible('b')).toBe(false);
        expect(columnsToRender.value.map((c) => c.name)).toEqual(['a', 'c']);
    });

    it('toggles a column on and off', () => {
        const { toggleColumn, isColumnVisible } = useKinetixColumnVisibility(
            () => [col('a'), col('b')],
        );

        toggleColumn('a');
        expect(isColumnVisible('a')).toBe(false);

        toggleColumn('a');
        expect(isColumnVisible('a')).toBe(true);
    });

    it('never hides the final visible column', () => {
        const { toggleColumn, isColumnVisible, columnsToRender } =
            useKinetixColumnVisibility(() => [col('a'), col('b')]);

        toggleColumn('a');
        // b is the last one standing — toggling it off is a no-op.
        toggleColumn('b');

        expect(isColumnVisible('b')).toBe(true);
        expect(columnsToRender.value).toHaveLength(1);
    });

    it('shows a column that arrives later and keeps the ones the user hid', async () => {
        const columns = ref([col('report'), col('status'), col('created')]);
        const { toggleColumn, columnsToRender } = useKinetixColumnVisibility(
            () => columns.value,
        );
        const shown = () => columnsToRender.value.map((c) => c.name);

        toggleColumn('status');
        columns.value = [
            col('report'),
            col('parameters'),
            col('notes', true),
            col('status'),
            col('created'),
        ];
        await nextTick();
        expect(shown()).toEqual(['report', 'parameters', 'created']);

        // Hidden by the user, gone, and back: still hidden.
        toggleColumn('parameters');
        columns.value = [col('report'), col('created')];
        await nextTick();
        columns.value = [col('report'), col('parameters'), col('created')];
        await nextTick();
        expect(shown()).toEqual(['report', 'created']);
    });

    it('does not count a column that is gone as the one left on screen', async () => {
        const columns = ref([col('a'), col('b')]);
        const { toggleColumn, columnsToRender } = useKinetixColumnVisibility(
            () => columns.value,
        );

        columns.value = [col('a')];
        await nextTick();
        toggleColumn('a');

        expect(columnsToRender.value).toHaveLength(1);
    });
});
