/**
 * Class-string helpers mirroring shadcn-vue **new-york-v4** for the non-Reka,
 * "built from scratch" elements (button, badge, input). Kinetix uses these so
 * its buttons/badges/inputs match the official shadcn-vue design exactly,
 * without importing the consumer's per-app `@/components/ui/*` files.
 *
 * Strings are kept literal (Tailwind JIT-safe). `danger`/status variants beyond
 * the shadcn set live in `useStatusColor`.
 */

export type ButtonVariant =
    | 'default'
    | 'destructive'
    | 'outline'
    | 'secondary'
    | 'ghost'
    | 'link'
    // Kinetix status variants (extend shadcn with the success/warning/info tokens).
    | 'success'
    | 'warning'
    | 'info'
    // A ghost that keeps the surrounding text color — for controls sitting on
    // a colored fill (a solid alert), where accent-gray would clash.
    | 'ghost-current';

export type ButtonSize =
    | 'default'
    | 'sm'
    | 'lg'
    | 'icon'
    | 'icon-sm'
    | 'icon-lg';

const BUTTON_BASE =
    "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive";

const BUTTON_VARIANTS: Record<ButtonVariant, string> = {
    default: 'bg-primary text-primary-foreground hover:bg-primary/90',
    destructive:
        'bg-destructive text-white hover:bg-destructive/90 focus-visible:ring-destructive/20 dark:focus-visible:ring-destructive/40 dark:bg-destructive/60',
    outline:
        'border border-input bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:bg-input/30 dark:border-input dark:hover:bg-input/50',
    secondary: 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
    ghost: 'hover:bg-accent hover:text-accent-foreground dark:hover:bg-accent/50',
    link: 'text-primary underline-offset-4 hover:underline',
    success:
        'bg-success text-success-foreground hover:bg-success/90 focus-visible:ring-success/20',
    warning:
        'bg-warning text-warning-foreground hover:bg-warning/90 focus-visible:ring-warning/20',
    info: 'bg-info text-info-foreground hover:bg-info/90 focus-visible:ring-info/20',
    'ghost-current': 'text-current hover:bg-current/15',
};

/**
 * Map a Kinetix action `color` (primary/danger/success/warning/info/gray/
 * secondary) to the matching button variant. `gray` → outline.
 */
export function actionButtonVariant(color?: string | null): ButtonVariant {
    switch (color) {
        case 'danger':
            return 'destructive';
        case 'success':
            return 'success';
        case 'warning':
            return 'warning';
        case 'info':
            return 'info';
        case 'gray':
            return 'outline';
        case 'secondary':
            return 'secondary';
        case 'link':
            return 'link';
        default:
            return 'default';
    }
}

/** Map a Kinetix action `size` (xs/sm/md/lg) to a shadcn button size. */
export function actionButtonSize(size?: string | null): ButtonSize {
    switch (size) {
        case 'xs':
        case 'sm':
            return 'sm';
        case 'lg':
            return 'lg';
        default:
            return 'default';
    }
}

const BUTTON_SIZES: Record<ButtonSize, string> = {
    default: 'h-9 px-4 py-2 has-[>svg]:px-3',
    sm: 'h-8 rounded-md gap-1.5 px-3 has-[>svg]:px-2.5',
    lg: 'h-10 rounded-md px-6 has-[>svg]:px-4',
    icon: 'size-9',
    'icon-sm': 'size-8',
    'icon-lg': 'size-10',
};

export function buttonVariants(
    options: { variant?: ButtonVariant; size?: ButtonSize } = {},
): string {
    const { variant = 'default', size = 'default' } = options;

    return `${BUTTON_BASE} ${BUTTON_VARIANTS[variant]} ${BUTTON_SIZES[size]}`;
}

/**
 * A button's shape and size without its colors, for a button painted with a
 * color of its own (Kinetix has no class merger, so a color added on top of a
 * variant would fight the variant's own background).
 */
export function buttonShape(size: ButtonSize = 'default'): string {
    return `${BUTTON_BASE} ${BUTTON_SIZES[size]}`;
}

export type BadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

const BADGE_BASE =
    'inline-flex items-center justify-center rounded-full border px-2 py-0.5 text-xs font-medium w-fit whitespace-nowrap shrink-0 [&>svg]:size-3 gap-1 [&>svg]:pointer-events-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive transition-[color,box-shadow] overflow-hidden';

const BADGE_VARIANTS: Record<BadgeVariant, string> = {
    default:
        'border-transparent bg-primary text-primary-foreground [a&]:hover:bg-primary/90',
    secondary:
        'border-transparent bg-secondary text-secondary-foreground [a&]:hover:bg-secondary/90',
    destructive:
        'border-transparent bg-destructive text-white [a&]:hover:bg-destructive/90 focus-visible:ring-destructive/20 dark:focus-visible:ring-destructive/40 dark:bg-destructive/60',
    outline:
        'text-foreground [a&]:hover:bg-accent [a&]:hover:text-accent-foreground',
};

export function badgeVariants(
    options: { variant?: BadgeVariant } = {},
): string {
    const { variant = 'default' } = options;

    return `${BADGE_BASE} ${BADGE_VARIANTS[variant]}`;
}

/**
 * The unread-count pill pinned to a header trigger (notifications, "what's
 * new"). One recipe, because these buttons sit side by side in the same header
 * — two badges of different sizes on adjacent icons reads as a bug.
 *
 * Pair it with `aria-hidden`: the count belongs in the button's own
 * `aria-label`, not as a loose number for a screen reader to read out.
 */
export const triggerCountBadgeClass =
    'absolute -top-1 -right-1 flex min-w-[18px] items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-[18px] font-semibold text-primary-foreground';

/** shadcn-vue new-york-v4 input field classes. */
export const inputClass =
    'file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground dark:bg-input/30 border-input h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive';

/** shadcn-vue new-york-v4 textarea field classes. */
export const textareaClass =
    'border-input placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive dark:bg-input/30 flex field-sizing-content min-h-16 w-full rounded-md border bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 md:text-sm';

/**
 * Typography for rendered Markdown (`v-html` of server-sanitized HTML): the
 * one recipe for the rich editor's preview and announcement bodies. Blocks
 * get a little air between them, lists their markers, links an underline.
 */
export const markdownContentClass =
    '[&>*+*]:mt-2 [&_h1]:text-xl [&_h1]:font-semibold [&_h2]:text-lg [&_h2]:font-semibold [&_ul]:pl-5 [&_ol]:pl-5 [&_ul]:list-disc [&_ol]:list-decimal [&_blockquote]:pl-3 [&_blockquote]:border-l-2 [&_blockquote]:border-border [&_blockquote]:text-muted-foreground [&_code]:rounded [&_code]:px-1 [&_code]:bg-muted [&_a]:underline [&_a]:underline-offset-4 [&_a]:font-medium [&_a]:text-primary';

/**
 * shadcn-vue new-york-v4 tab strip. It is as wide as its tabs, up to its
 * container, and scrolls sideways past that, so a long set of tabs never
 * widens a phone's page. The strip starts at the start (a centered strip
 * that overflows clips its first tab out of reach). Its scrollbar is hidden:
 * a classic one is taller than the strip's padding and covered the labels;
 * the strip still scrolls by touch, wheel and arrow keys, and the tab cut at
 * the edge says there is more.
 */
export const tabsListClass =
    'h-9 rounded-lg p-1 gap-1 inline-flex max-w-full items-center justify-start overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden bg-muted text-muted-foreground';

/**
 * The ✕ on a tag chip: a 24px target (the WCAG 2.5.8 minimum) around a 12px
 * icon. The negative margins keep the chip as compact as the icon alone.
 */
export const tagRemoveButtonClass =
    '-my-1 -mr-1.5 size-6 grid shrink-0 place-items-center rounded-sm text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

/** A tab in {@link tabsListClass}. */
export const tabsTriggerClass =
    'gap-1.5 px-3 py-1 text-sm font-medium data-[state=active]:shadow-sm inline-flex cursor-pointer touch-manipulation items-center rounded-md whitespace-nowrap transition-all focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 data-[state=active]:bg-background data-[state=active]:text-foreground';

/**
 * shadcn-vue new-york-v4 floating-surface recipes (single source of truth —
 * never hand-copy these into a component). The animation set is the full v4
 * contract: fade + zoom on open/close plus a directional slide from the
 * anchored side. Each consumer adds its OWN reka viewport vars, since their
 * names are per-primitive, e.g.
 * `max-h-(--reka-select-content-available-height) origin-(--reka-select-content-transform-origin)`.
 */
export const popoverAnimationClass =
    'data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2';

/**
 * Where "now" is in a picker: today's day, this month or year, the current
 * hour and minute. Bold with an inset ring, so it reads apart from hover and
 * range shading (accent) and from the selection (primary fill), and is not
 * conveyed by colour alone.
 */
export const pickerCurrentClass =
    'font-semibold ring-1 ring-inset ring-primary/50';

/** v4 popover panel (calendar/pickers/filters hosts add their own padding). */
export const popoverContentClass = `bg-popover text-popover-foreground ${popoverAnimationClass} z-[var(--kinetix-z-popover,120)] rounded-md border shadow-md outline-none`;

/** v4 dropdown/select menu panel (list surfaces: min width + tight padding). */
export const menuContentClass = `${popoverContentClass} min-w-[8rem] overflow-x-hidden overflow-y-auto p-1`;

/** v4 tooltip: inverted surface, small balanced text. */
export const tooltipContentClass = `bg-foreground text-background ${popoverAnimationClass} z-[var(--kinetix-z-popover,120)] w-fit rounded-md px-3 py-1.5 text-xs text-balance`;
