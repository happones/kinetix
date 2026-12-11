import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
    forgetCookie,
    readCookie,
    writeCookie,
} from '@/composables/kinetixCookies';

describe('kinetixCookies', () => {
    beforeEach(() => {
        forgetCookie('kx_a');
        forgetCookie('kx.b');
    });

    afterEach(() => vi.restoreAllMocks());

    it('reads back what it writes, decoded', () => {
        writeCookie('kx_a', encodeURIComponent('a b'));

        expect(readCookie('kx_a')).toBe('a b');
        expect(readCookie('kx_missing')).toBeNull();
    });

    it('matches the name literally, regex characters included', () => {
        document.cookie = 'kxXb=1;path=/';

        expect(readCookie('kx.b')).toBeNull();
    });

    it('keeps an undecodable value as it is instead of throwing', () => {
        document.cookie = 'kx_a=%E0%A4%A;path=/';

        expect(readCookie('kx_a')).toBe('%E0%A4%A');
    });

    it('writes the site-wide attributes, with a domain when given', () => {
        const writes: string[] = [];
        vi.spyOn(document, 'cookie', 'set').mockImplementation((value) => {
            writes.push(value);
        });

        writeCookie('kx_a', 'v', { days: 2 });
        writeCookie('kx_a', 'v', { domain: 'example.com' });
        forgetCookie('kx_a');

        expect(writes).toEqual([
            'kx_a=v;path=/;max-age=172800;SameSite=Lax',
            'kx_a=v;path=/;max-age=31536000;SameSite=Lax;domain=example.com',
            'kx_a=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT;SameSite=Lax',
        ]);
    });

    it('forgets a cookie', () => {
        writeCookie('kx_a', 'v');
        forgetCookie('kx_a');

        expect(readCookie('kx_a')).toBeNull();
    });
});
