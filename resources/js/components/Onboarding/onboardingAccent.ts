/**
 * Accent colors for the onboarding card. Each is a solid dark enough to carry
 * white text at AA (amber carries dark text instead); tints are derived from
 * it with Tailwind's opacity modifiers, so one value serves light and dark.
 */
export type KinetixOnboardingAccent =
    | 'auto'
    | 'primary'
    | 'blue'
    | 'indigo'
    | 'violet'
    | 'emerald'
    | 'amber'
    | 'rose';

interface AccentColors {
    solid: string;
    foreground: string;
}

const WHITE = 'oklch(0.99 0 0)';

const ACCENTS: Record<
    Exclude<KinetixOnboardingAccent, 'auto'>,
    AccentColors
> = {
    primary: {
        solid: 'var(--primary)',
        foreground: 'var(--primary-foreground)',
    },
    blue: { solid: 'oklch(0.5 0.2 258)', foreground: WHITE },
    indigo: { solid: 'oklch(0.48 0.21 277)', foreground: WHITE },
    violet: { solid: 'oklch(0.5 0.23 293)', foreground: WHITE },
    emerald: { solid: 'oklch(0.5 0.12 162)', foreground: WHITE },
    amber: {
        solid: 'oklch(0.77 0.16 70)',
        foreground: 'oklch(0.25 0.06 60)',
    },
    rose: { solid: 'oklch(0.52 0.2 15)', foreground: WHITE },
};

/**
 * Whether the theme's `--primary` has a visible hue. The starter kit's
 * neutral theme makes it near-black (or near-white in dark mode), and an
 * "accent" in that color reads as grey. Measured on a 1px canvas so any CSS
 * color syntax (oklch, hsl, hex) works; false when it cannot be measured.
 */
export function themePrimaryHasHue(): boolean {
    if (typeof document === 'undefined') {
        return false;
    }

    try {
        const probe = document.createElement('span');
        probe.style.color = 'var(--primary)';
        document.body.appendChild(probe);
        const color = getComputedStyle(probe).color;
        probe.remove();

        const context = document.createElement('canvas').getContext('2d');

        if (!context || !color) {
            return false;
        }

        context.fillStyle = color;
        context.fillRect(0, 0, 1, 1);
        const [red = 0, green = 0, blue = 0] = context.getImageData(
            0,
            0,
            1,
            1,
        ).data;

        return Math.max(red, green, blue) - Math.min(red, green, blue) > 40;
    } catch {
        return false;
    }
}

/**
 * The CSS variables the card reads (`--kinetix-onboarding-accent` and its
 * `-foreground`). `auto` follows the theme's primary when it has a hue, and
 * falls back to blue when the theme is neutral.
 */
export function onboardingAccentStyle(
    accent: KinetixOnboardingAccent,
    primaryHasHue: boolean,
): Record<string, string> {
    const name =
        accent === 'auto' ? (primaryHasHue ? 'primary' : 'blue') : accent;
    const colors = ACCENTS[name] ?? ACCENTS.blue;

    return {
        '--kinetix-onboarding-accent': colors.solid,
        '--kinetix-onboarding-accent-foreground': colors.foreground,
    };
}
