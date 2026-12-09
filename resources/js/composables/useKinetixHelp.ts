import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    isKinetixFetchError,
    kinetixFetch,
    kinetixRoutePrefix,
} from '@/composables/useKinetixHttp';
import {
    useKinetixSearch,
    useKinetixSearchAnnouncer,
} from '@/composables/useKinetixSearch';
import { useKinetixSearchLimits } from '@/composables/useKinetixSearchLimits';
import type {
    KinetixHelpArticleDetail,
    KinetixHelpArticleSummary,
    KinetixHelpSearchResult,
    KinetixSharedProps,
} from '@/types/kinetix';

/**
 * Client cache, keyed by locale (and slug), shared across every Help Center
 * instance for the page's lifetime. Switching language back and forth — or
 * walking prev/next through articles already read — costs no request, and a
 * cache entry can never be served to the wrong language because the language
 * IS the key.
 */
const articleListCache = new Map<string, KinetixHelpArticleSummary[]>();
const articleCache = new Map<string, KinetixHelpArticleDetail>();

/** Drop every cached help payload (call after editing articles in-app). */
export function clearKinetixHelpCache(): void {
    articleListCache.clear();
    articleCache.clear();
}

/**
 * Data layer for the Help Center components, talking to Kinetix's help
 * endpoints (article list, rendered article, search). The route prefix
 * (incl. any team segment) comes from the shared `kinetix_config`, and every
 * payload is already permission-filtered server-side.
 *
 * **Locale-aware end to end.** Every request carries the active language, so
 * the server can serve it without depending on the ambient app locale, the URL
 * varies per language (no cache can hand one language's payload to another),
 * and a switch in the language selector re-fetches the list and the open
 * article automatically — no page reload, no stale copy. `loadArticle()` also
 * accepts an explicit locale, which is what powers the per-article "read this
 * in…" switcher.
 */
export function useKinetixHelp() {
    const page = usePage<KinetixSharedProps>();
    const { locale: i18nLocale, t } = useI18n();

    /** The language help content is requested in (the app's active one). */
    const locale = computed<string>(
        () =>
            (i18nLocale.value as string) ||
            page.props.kinetix_locale?.current ||
            'en',
    );

    const base = (): string => `/${kinetixRoutePrefix(page)}/help`;

    const withLocale = (url: string, code: string): string =>
        `${url}${url.includes('?') ? '&' : '?'}locale=${encodeURIComponent(code)}`;

    const articles = ref<KinetixHelpArticleSummary[]>([]);
    const loading = ref(false);
    /** The list failed to load: not the same thing as a manual with no articles. */
    const articlesError = ref(false);

    const article = ref<KinetixHelpArticleDetail | null>(null);
    const articleLoading = ref(false);
    const articleError = ref(false);
    /**
     * The article is missing or denied (404/403), as opposed to a request that
     * failed and is worth retrying. Only meaningful while `articleError` is set.
     */
    const articleNotFound = ref(false);

    const limits = useKinetixSearchLimits();
    const searcher = useKinetixSearch<KinetixHelpSearchResult[]>({
        fetcher: async (query, { signal }) => {
            const data = await kinetixFetch<{
                results: KinetixHelpSearchResult[];
            }>(
                withLocale(
                    `${base()}/search?q=${encodeURIComponent(query.trim())}`,
                    locale.value,
                ),
                { signal },
            );

            return { value: data?.results ?? [] };
        },
        // The index needs two characters at least, the server may want more.
        minChars: () => Math.max(2, limits.minChars.value),
        cacheKey: () =>
            `${kinetixRoutePrefix(page)}:help.search:${locale.value}`,
        onSettled: useKinetixSearchAnnouncer<KinetixHelpSearchResult[]>({
            count: (list) => list.length,
            tooShort: false,
        }),
    });

    const results = computed<KinetixHelpSearchResult[]>(
        () => searcher.results.value ?? [],
    );
    const searching = searcher.loading;
    /** Message of a failed search (newest request only); null otherwise. */
    const searchError = computed<string | null>(() =>
        searcher.status.value === 'error' ||
        searcher.status.value === 'expired' ||
        (searcher.status.value === 'throttled' && !searcher.retrying.value)
            ? (searcher.message.value ?? t('kinetix.action_failed'))
            : null,
    );

    /** What has been asked for, so a locale switch can replay it. */
    const loadedSlug: Ref<string | null> = ref(null);
    const loadedArticleLocale: Ref<string | null> = ref(null);
    const listLoaded = ref(false);

    async function loadArticles(): Promise<void> {
        const code = locale.value;
        listLoaded.value = true;

        const cached = articleListCache.get(code);

        if (cached) {
            articles.value = cached;
            articlesError.value = false;

            return;
        }

        loading.value = true;
        articlesError.value = false;

        try {
            const data = await kinetixFetch<{
                articles: KinetixHelpArticleSummary[];
            }>(withLocale(base(), code));

            articles.value = data?.articles ?? [];
            articleListCache.set(code, articles.value);
        } catch {
            // Nothing is cached, so a retry asks the server again.
            articles.value = [];
            articlesError.value = true;
        } finally {
            loading.value = false;
        }
    }

    /**
     * Load a rendered article. Pass `articleLocale` to read it in a specific
     * language (the per-article switcher) instead of the app's.
     */
    async function loadArticle(
        slug: string,
        articleLocale?: string,
    ): Promise<void> {
        const code = articleLocale ?? locale.value;
        loadedSlug.value = slug;
        loadedArticleLocale.value = articleLocale ?? null;

        const key = `${code}|${slug}`;
        const cached = articleCache.get(key);

        if (cached) {
            article.value = cached;
            articleError.value = false;
            articleNotFound.value = false;

            return;
        }

        articleLoading.value = true;
        articleError.value = false;
        articleNotFound.value = false;

        try {
            const data = await kinetixFetch<KinetixHelpArticleDetail>(
                withLocale(
                    `${base()}/article/${encodeURIComponent(slug)}`,
                    code,
                ),
            );

            article.value = data;

            if (data) {
                articleCache.set(key, data);
            }
        } catch (error) {
            article.value = null;
            articleError.value = true;
            articleNotFound.value =
                isKinetixFetchError(error) &&
                (error.status === 404 || error.status === 403);
        } finally {
            articleLoading.value = false;
        }
    }

    /** Ask again for the article last requested, in the same language. */
    async function reloadArticle(): Promise<void> {
        if (loadedSlug.value !== null) {
            await loadArticle(
                loadedSlug.value,
                loadedArticleLocale.value ?? undefined,
            );
        }
    }

    /** Searches now; dropping under the minimum cancels the request in flight. */
    async function search(query: string): Promise<void> {
        // Nothing typed (or only spaces): no request, no announcement.
        if (query.trim() === '') {
            searcher.reset();

            return;
        }

        await searcher.search(query, { immediate: true });
    }

    /** The same, after the shared quiet-typing delay: bind it to an input. */
    function searchDebounced(query: string): void {
        if (query.trim() === '') {
            searcher.reset();

            return;
        }

        void searcher.search(query);
    }

    // The app language changed (language switcher): re-fetch whatever this
    // instance is showing. Without this the Help Center would keep rendering
    // the previous language until a full page load, because an Inertia reload
    // re-renders the page component without re-running onMounted.
    watch(locale, () => {
        searcher.reset();

        if (listLoaded.value) {
            void loadArticles();
        }

        // An explicitly chosen article language wins over the app's.
        if (loadedSlug.value !== null && loadedArticleLocale.value === null) {
            void loadArticle(loadedSlug.value);
        }
    });

    return {
        locale,
        articles,
        loading,
        articlesError,
        article,
        articleLoading,
        articleError,
        articleNotFound,
        results,
        searching,
        searchError,
        loadArticles,
        loadArticle,
        reloadArticle,
        search,
        searchDebounced,
    };
}
