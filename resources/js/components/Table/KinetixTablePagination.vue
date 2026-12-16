<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import KinetixSelect from '../KinetixSelect.vue';

interface PaginationData {
    perPage: number;
    hasMore: boolean;
    /** Null in cursor mode: a cursor has no page number. */
    currentPage: number | null;
    /** Null when the table is simple- or cursor-paginated (no COUNT(*)). */
    total: number | null;
    /** The total is a cached count, so it is shown as "about N". */
    totalIsApproximate?: boolean;
    lastPage: number | null;
    from: number | null;
    to: number | null;
    nextCursor?: string | null;
    prevCursor?: string | null;
    onFirstPage?: boolean | null;
}

const props = defineProps<{
    pagination: PaginationData;
    paginationPageOptions: number[];
}>();

const emit = defineEmits<{
    (e: 'change-page', page: number): void;
    /** Cursor mode: null rewinds to the first page. */
    (e: 'change-cursor', cursor: string | null): void;
    (e: 'change-per-page', perPage: number): void;
}>();

const { t } = useI18n();

// DRY: the shared shadcn button recipe — never re-write button classes.
const pagerButtonClass =
    buttonVariants({ variant: 'outline', size: 'icon-sm' }) +
    ' text-muted-foreground';

/**
 * Cursor mode navigates by opaque seek positions: no page number, no offsets,
 * no total. Simple mode keeps page numbers but has no total either. In both
 * cases the footer omits what the server deliberately did not compute rather
 * than rendering placeholders.
 */
const isCursor = computed(() => props.pagination.currentPage === null);

const isSimple = computed(
    () => !isCursor.value && props.pagination.lastPage === null,
);

/** True in both count-free modes: no first/last jumps, no total. */
const isCountFree = computed(() => isCursor.value || isSimple.value);

const isFirstPage = computed(() =>
    isCursor.value
        ? (props.pagination.onFirstPage ?? !props.pagination.prevCursor)
        : (props.pagination.currentPage ?? 1) <= 1,
);

const isLastPage = computed(() =>
    isCountFree.value
        ? !props.pagination.hasMore
        : props.pagination.currentPage === props.pagination.lastPage,
);

const goPrevious = (): void => {
    if (isCursor.value) {
        emit('change-cursor', props.pagination.prevCursor ?? null);

        return;
    }

    emit('change-page', (props.pagination.currentPage ?? 1) - 1);
};

/** Only rendered when a last page is known, so the fallbacks never fire. */
const goLast = (): void => {
    emit(
        'change-page',
        props.pagination.lastPage ?? props.pagination.currentPage ?? 1,
    );
};

const goNext = (): void => {
    if (isCursor.value) {
        emit('change-cursor', props.pagination.nextCursor ?? null);

        return;
    }

    emit('change-page', (props.pagination.currentPage ?? 1) + 1);
};

const getPerPageOptions = (options?: number[]) => {
    const record: Record<string, string> = {};

    if (options) {
        options.forEach((opt) => {
            record[String(opt)] = String(opt);
        });
    }

    return record;
};
</script>

<template>
    <div
        class="sm:flex-row gap-4 px-6 py-4 flex flex-col items-center justify-between border-t border-border bg-muted/20"
    >
        <div class="text-xs font-medium text-muted-foreground">
            <span v-if="isCursor">&nbsp;</span>
            <span v-else-if="isSimple && pagination.from !== null">
                {{
                    t('kinetix.showing_range', {
                        from: pagination.from,
                        to: pagination.to,
                    })
                }}
            </span>
            <span v-else-if="!isCountFree && (pagination.total ?? 0) > 0">
                {{
                    t(
                        pagination.totalIsApproximate
                            ? 'kinetix.showing_records_approximate'
                            : 'kinetix.showing_records',
                        {
                            from: pagination.from,
                            to: pagination.to,
                            total: pagination.total,
                        },
                    )
                }}
            </span>
            <span v-else>{{ t('kinetix.no_records') }}</span>
        </div>

        <!-- Wraps: the pager and the page size don't fit one phone-width
             row, and the card clipped both ends of it. -->
        <div
            class="gap-x-4 gap-y-3 flex max-w-full flex-wrap items-center justify-center"
        >
            <nav
                :aria-label="t('kinetix.pagination')"
                class="gap-1 flex items-center"
            >
                <button
                    v-if="!isCountFree"
                    type="button"
                    data-testid="page-first"
                    :aria-label="t('kinetix.first_page')"
                    data-kinetix-tooltip
                    :class="pagerButtonClass"
                    :disabled="isFirstPage"
                    @click="emit('change-page', 1)"
                >
                    <ChevronsLeft class="h-4 w-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    data-testid="page-prev"
                    :aria-label="t('kinetix.previous_page')"
                    data-kinetix-tooltip
                    :class="pagerButtonClass"
                    :disabled="isFirstPage"
                    @click="goPrevious"
                >
                    <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                </button>
                <span
                    class="text-xs font-medium mx-2 whitespace-nowrap text-muted-foreground"
                >
                    <!-- A cursor has no page number to show. -->
                    <template v-if="isCursor">&nbsp;</template>
                    <template v-else-if="isSimple">
                        {{
                            t('kinetix.page_number', {
                                current: pagination.currentPage,
                            })
                        }}
                    </template>
                    <template v-else>
                        {{
                            t('kinetix.page_of', {
                                current: pagination.currentPage,
                                total: pagination.lastPage,
                            })
                        }}
                    </template>
                </span>
                <button
                    type="button"
                    data-testid="page-next"
                    :aria-label="t('kinetix.next_page')"
                    data-kinetix-tooltip
                    :class="pagerButtonClass"
                    :disabled="isLastPage"
                    @click="goNext"
                >
                    <ChevronRight class="h-4 w-4" aria-hidden="true" />
                </button>
                <button
                    v-if="!isCountFree"
                    type="button"
                    data-testid="page-last"
                    :aria-label="t('kinetix.last_page')"
                    data-kinetix-tooltip
                    :class="pagerButtonClass"
                    :disabled="isLastPage"
                    @click="goLast"
                >
                    <ChevronsRight class="h-4 w-4" aria-hidden="true" />
                </button>
            </nav>

            <!-- Page Size selector -->
            <div class="gap-2 text-xs flex items-center text-muted-foreground">
                <span class="whitespace-nowrap">{{
                    t('kinetix.per_page')
                }}</span>
                <div class="w-16">
                    <KinetixSelect
                        :aria-label="t('kinetix.per_page')"
                        :value="pagination.perPage"
                        :options="getPerPageOptions(paginationPageOptions)"
                        @update:value="emit('change-per-page', Number($event))"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
