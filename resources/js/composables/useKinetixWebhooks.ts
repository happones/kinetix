import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import type {
    KinetixSharedProps,
    KinetixWebhookEndpoint,
    KinetixWebhookLog,
} from '@/types/kinetix';

/**
 * CRUD + operations for the customer webhook dashboard, talking to Kinetix's
 * `webhooks` endpoints. Secrets are returned only by `create()` / `rotate()`.
 */
export function useKinetixWebhooks() {
    const page = usePage<KinetixSharedProps>();
    const base = (): string => `/${kinetixRoutePrefix(page)}/webhooks`;

    const endpoints = ref<KinetixWebhookEndpoint[]>([]);
    const availableEvents = ref<Record<string, string>>({});
    /** The events a test can send an example of. */
    const exampleEvents = ref<string[]>([]);
    /** The service recommended to try webhooks; null for none. */
    const catcherUrl = ref<string | null>(null);
    const loading = ref(false);

    async function load(): Promise<void> {
        loading.value = true;

        try {
            const data = await kinetixFetch<{
                endpoints: KinetixWebhookEndpoint[];
                events: Record<string, string>;
                examples?: string[];
                catcher?: string | null;
            }>(base());
            endpoints.value = data?.endpoints ?? [];
            availableEvents.value = data?.events ?? {};
            exampleEvents.value = data?.examples ?? [];
            catcherUrl.value = data?.catcher ?? null;
        } finally {
            loading.value = false;
        }
    }

    async function create(
        payload: Partial<KinetixWebhookEndpoint>,
    ): Promise<{ secret: string } | null> {
        return kinetixFetch<{ secret: string }>(base(), {
            method: 'POST',
            body: payload,
        });
    }

    async function update(
        endpoint: KinetixWebhookEndpoint,
        payload: Partial<KinetixWebhookEndpoint>,
    ): Promise<unknown> {
        return kinetixFetch(`${base()}/${endpoint.id}`, {
            method: 'PUT',
            body: payload,
        });
    }

    async function remove(endpoint: KinetixWebhookEndpoint): Promise<unknown> {
        return kinetixFetch(`${base()}/${endpoint.id}`, { method: 'DELETE' });
    }

    async function rotate(
        endpoint: KinetixWebhookEndpoint,
    ): Promise<{ secret: string } | null> {
        return kinetixFetch<{ secret: string }>(
            `${base()}/${endpoint.id}/rotate`,
            {
                method: 'POST',
            },
        );
    }

    /** Queue a test; with `event`, the example of that event. */
    async function test(
        endpoint: KinetixWebhookEndpoint,
        event?: string | null,
    ): Promise<unknown> {
        return kinetixFetch(`${base()}/${endpoint.id}/test`, {
            method: 'POST',
            ...(event ? { body: { event } } : {}),
        });
    }

    async function logs(
        endpoint: KinetixWebhookEndpoint,
    ): Promise<KinetixWebhookLog[]> {
        const data = await kinetixFetch<{ data: KinetixWebhookLog[] }>(
            `${base()}/${endpoint.id}/logs`,
        );

        return data?.data ?? [];
    }

    return {
        endpoints,
        availableEvents,
        exampleEvents,
        catcherUrl,
        loading,
        load,
        create,
        update,
        remove,
        rotate,
        test,
        logs,
    };
}
