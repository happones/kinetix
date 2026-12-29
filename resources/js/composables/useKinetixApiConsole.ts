import { ref } from 'vue';
import type { KinetixDocsRequestForm, KinetixToken } from '@/types/kinetix';

/** What the reader wrote in a request form. */
export interface KinetixApiConsoleInput {
    /** By `in:name` (`path:product`). An empty optional one isn't sent. */
    parameters: Record<string, string>;
    json: string;
    fields: Record<string, string>;
    files: Record<string, File | null>;
    /** The token or key; `user:password` when the API asks for those. */
    credential: string;
}

export interface KinetixApiConsoleResponse {
    status: number;
    statusText: string;
    duration: number;
    size: number;
    contentType: string;
    headers: [string, string][];
    /** Null: not a text (an image, a file). */
    body: string | null;
    /** The body was longer than what is shown. */
    cut: boolean;
}

/** Characters of an answer shown: more would freeze the page. */
const MAX_BODY = 200_000;

/**
 * The credential, for as long as the page is open: moving between the
 * reference's pages keeps it, a reload forgets it. Never in the browser's
 * storage, where any script of the site could read it later.
 */
const credentials = ref<Record<string, string>>({});

/** The token created here, to revoke it. */
const created = ref<{ token: string; model: KinetixToken } | null>(null);

export function useKinetixApiCredentials() {
    return { credentials, created };
}

/** Whether sending this can change something. */
export function changesData(method: string): boolean {
    return !['GET', 'HEAD', 'OPTIONS'].includes(method.toUpperCase());
}

/** The names of what's missing or can't be sent, by `in:name`. */
export function invalidParameters(
    form: KinetixDocsRequestForm,
    input: KinetixApiConsoleInput,
): string[] {
    return form.parameters
        .map((parameter) => ({
            parameter,
            key: `${parameter.in}:${parameter.name}`,
        }))
        .filter(({ parameter, key }) => {
            const value = (input.parameters[key] ?? '').trim();

            return parameter.in === 'path'
                ? // `..` would walk up to another endpoint.
                  ['', '.', '..'].includes(value)
                : parameter.required && value === '';
        })
        .map(({ key }) => key);
}

/** The address the form asks for. */
export function requestUrl(
    form: KinetixDocsRequestForm,
    input: KinetixApiConsoleInput,
): string {
    const value = (kind: string, name: string): string =>
        (input.parameters[`${kind}:${name}`] ?? '').trim();

    const path = form.path.replace(/\{([^{}]+)\}/g, (all, name: string) =>
        value('path', name) === ''
            ? all
            : encodeURIComponent(value('path', name)),
    );

    const query = form.parameters
        .filter(
            (parameter) =>
                parameter.in === 'query' &&
                value('query', parameter.name) !== '',
        )
        .map(
            (parameter) =>
                `${encodeURIComponent(parameter.name)}=${encodeURIComponent(value('query', parameter.name))}`,
        );

    if (form.auth?.in === 'query' && input.credential !== '') {
        query.push(
            `${encodeURIComponent(form.auth.name)}=${encodeURIComponent(input.credential)}`,
        );
    }

    return `${form.baseUrl}${path}${query.length ? `?${query.join('&')}` : ''}`;
}

function headersOf(
    form: KinetixDocsRequestForm,
    input: KinetixApiConsoleInput,
): Headers {
    const headers = new Headers(form.headers);

    for (const parameter of form.parameters) {
        const value = (
            input.parameters[`${parameter.in}:${parameter.name}`] ?? ''
        ).trim();

        if (parameter.in === 'header' && value !== '') {
            headers.set(parameter.name, value);
        }
    }

    if (form.auth?.in === 'header' && input.credential !== '') {
        headers.set(
            form.auth.name,
            form.auth.type === 'bearer'
                ? `Bearer ${input.credential}`
                : form.auth.type === 'basic'
                  ? `Basic ${btoa(String.fromCharCode(...new TextEncoder().encode(input.credential)))}`
                  : input.credential,
        );
    }

    return headers;
}

function bodyOf(
    form: KinetixDocsRequestForm,
    input: KinetixApiConsoleInput,
): BodyInit | undefined {
    if (form.body === null) {
        return undefined;
    }

    if (form.body.type === 'json') {
        return input.json.trim() === '' ? undefined : input.json;
    }

    const body =
        form.body.type === 'form' ? new URLSearchParams() : new FormData();

    for (const field of form.body.fields) {
        const value = input.fields[field.name] ?? '';

        if (value !== '') {
            body.append(field.name, value);
        }
    }

    if (body instanceof FormData) {
        for (const name of form.body.files) {
            const file = input.files[name];

            if (file) {
                body.append(name, file);
            }
        }
    }

    return body;
}

/**
 * Send it from the browser, as any other client of the API would: with the
 * credential and nothing of the page's own session. The header tells this
 * app's API not to take it for a call of its own pages.
 */
export async function sendApiRequest(
    form: KinetixDocsRequestForm,
    input: KinetixApiConsoleInput,
    signal?: AbortSignal,
): Promise<KinetixApiConsoleResponse> {
    const url = requestUrl(form, input);
    const own =
        new URL(url, window.location.href).origin === window.location.origin;
    const started = performance.now();

    const headers = headersOf(form, input);

    // Said to this app only: another API would refuse a header it doesn't know.
    if (own) {
        headers.set('X-Kinetix-Console', '1');
    }

    const response = await fetch(url, {
        method: form.method,
        headers,
        body: bodyOf(form, input),
        credentials: 'omit',
        referrerPolicy: 'no-referrer',
        mode: own ? 'same-origin' : 'cors',
        cache: 'no-store',
        signal,
    });

    const blob = await response.blob();
    const duration = Math.round(performance.now() - started);
    const contentType = response.headers.get('content-type') ?? '';
    const isText =
        blob.size === 0 ||
        /json|text|xml|javascript|html|csv|urlencoded/i.test(contentType);
    const text = isText ? await blob.text() : null;

    return {
        status: response.status,
        statusText: response.statusText,
        duration,
        size: blob.size,
        contentType,
        headers: [...response.headers.entries()],
        body: text === null ? null : text.slice(0, MAX_BODY),
        cut: text !== null && text.length > MAX_BODY,
    };
}
