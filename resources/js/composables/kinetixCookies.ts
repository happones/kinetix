/**
 * Browser cookies Kinetix reads and writes itself (the consent choice, the
 * appearance, the XSRF token): one place for the encoding, the attributes
 * and the server-side-rendering guard.
 */

const EXPIRED = 'Thu, 01 Jan 1970 00:00:00 GMT';

export interface KinetixCookieOptions {
    /** Days the cookie lives (default 365). */
    days?: number;
    /** Domain shared with every subdomain; omit for the current host only. */
    domain?: string | null;
}

function escapeRegExp(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/** A cookie's decoded value, or null when it is not set. */
export function readCookie(name: string): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(
        new RegExp(`(?:^|; )${escapeRegExp(name)}=([^;]*)`),
    );

    if (!match) {
        return null;
    }

    try {
        return decodeURIComponent(match[1]);
    } catch {
        return match[1];
    }
}

/** Write a cookie for the whole site (`path=/`, `SameSite=Lax`). */
export function writeCookie(
    name: string,
    value: string,
    options: KinetixCookieOptions = {},
): void {
    if (typeof document === 'undefined') {
        return;
    }

    const days = options.days ?? 365;
    const domain = options.domain ? `;domain=${options.domain}` : '';

    document.cookie = `${name}=${value};path=/;max-age=${days * 86400};SameSite=Lax${domain}`;
}

/**
 * Remove a cookie. Without a domain it removes the current host's own
 * cookie, leaving a domain-wide one with the same name in place.
 */
export function forgetCookie(name: string, domain?: string | null): void {
    if (typeof document === 'undefined') {
        return;
    }

    const scope = domain ? `;domain=${domain}` : '';

    // An expiry in the past, not `max-age=0`: some engines keep a cookie
    // that expires "now" for the rest of the millisecond.
    document.cookie = `${name}=;path=/;expires=${EXPIRED};SameSite=Lax${scope}`;
}
