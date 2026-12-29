import { vi } from 'vitest';

/**
 * `vi.waitFor()` gives up after one second, which a component loaded on demand
 * can exceed while the other files share the CPU: a different spec failed on
 * each busy run. A wait that is met sooner ends as soon as before.
 */
const waitFor = vi.waitFor.bind(vi);

vi.waitFor = ((callback, options) =>
    waitFor(
        callback,
        typeof options === 'number' ? options : { timeout: 8000, ...options },
    )) as typeof vi.waitFor;
