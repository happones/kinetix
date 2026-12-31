import type { Component } from 'vue';

/**
/**
 * A serialized conditional rule comparing another field's live value. Drives
 * client-side conditional visibility/disable/require in KinetixForm (see
 * `useKinetixFieldConditions`). Mirrors PHP's `FieldCondition`.
 */
export interface KinetixFieldCondition {
    field: string;
    operator:
        | 'equals'
        | 'notEquals'
        | 'in'
        | 'notIn'
        | 'truthy'
        | 'falsy'
        | 'filled'
        | 'blank';
    value?: unknown;
}

export interface KinetixAction {
    name: string;
    label: string;
    icon?: string;
    iconPosition?: 'before' | 'after';
    url?: string;
    shouldOpenInNewTab: boolean;
    color: string;
    size?: 'xs' | 'sm' | 'md' | 'lg';
    viewType: 'button' | 'link';
    shouldClose: boolean;
    shouldMarkAsRead: boolean;
    shouldMarkAsUnread: boolean;
    dispatchEvent?: string;
    dispatchData?: Record<string, unknown>;
    inertiaVisit?: { method?: string; [key: string]: unknown };
    httpRequest?: { method?: string; toast?: string; [key: string]: unknown };
    requiresConfirmation: boolean;
    modalHeading?: string | null;
    modalDescription?: string | null;
    modalIcon?: string | null;
    modalSubmitActionLabel?: string | null;
    modalCancelActionLabel?: string | null;
    type?: 'action' | 'group';
    actions?: KinetixAction[] | null;
    isDownload?: boolean;
    isPreview?: boolean;
    previewType?: string | null;
    shortcut?: string | null;
    isIconButton?: boolean;
    /** Opens an in-table record modal instead of navigating/dispatching. */
    modal?: 'create' | 'edit' | 'view' | 'delete' | null;
    /** Server-side BulkAction: routes to the signed bulk-action endpoint. */
    isSecureBulk?: boolean;
    /**
     * Server-side FormAction: opens a modal hosting `form` and POSTs the
     * submitted values to the signed form-action endpoint. See
     * Table::recordActions()/toolbarActions() with a FormAction subclass.
     */
    isFormAction?: boolean;
    /** The modal's form schema for a FormAction (null otherwise). */
    form?: KinetixFormActionForm | null;
    /** A row's FormAction: `form` is fetched for the row when the modal opens. */
    formOnOpen?: boolean;
    /**
     * A RouteFormAction: the modal submits to the app's own route, as an
     * Inertia visit, instead of the form-action endpoint.
     */
    submitTo?: { url: string; method: string } | null;
    /** The id of a <form> on the page this action submits (Action::submits()). */
    submitsForm?: string | null;
    /** Extra HTML attributes for the control (`Action::extraAttributes()`). */
    extraAttributes?: Record<string, string> | null;
}

/**
 * The serialised form a FormAction opens in its modal — the exact shape
 * KinetixForm's `form` prop expects (schema + data + rules + operation, plus
 * the optional Precognition fields). The server reconstructs the same form to
 * validate the submission, so these rules are informational on the client.
 */
export interface KinetixFormActionForm {
    schema: unknown[];
    data: Record<string, unknown>;
    rules: Record<string, unknown>;
    operation: string;
    precognitive?: boolean;
    validationUrl?: string | null;
    validationMethod?: string;
    /** Signed descriptor for server-driven reactivity ($get/$set). */
    recomputeDescriptor?: string | null;
}

export interface KinetixNotification {
    id: string;
    title: string;
    description?: string;
    status: 'info' | 'success' | 'warning' | 'danger';
    /** Milliseconds on screen; `null` = persistent (stays until closed). */
    duration?: number | null;
    created_at: string;
    read?: boolean;
    icon?: string;
    iconColor?: string;
    actions?: KinetixAction[];
    type?: string;
    /** Team PRIMARY key the notification is scoped to; null/absent = global. */
    team?: string | number | null;
}

/** Response of `GET {prefix}/notifications` (`kinetix.notifications.index`): the bell's JSON feed. */
export interface KinetixNotificationsFeed {
    notifications: KinetixNotification[];
}

/** Public-safe Kinetix runtime config shared with Inertia page props. */
export interface KinetixConfig {
    database: boolean;
    /** Kinetix's own endpoint prefix, with the team segment already resolved. */
    route_prefix: string;
    /** The team rides in the host (`kinetix.tenancy.domain`), not the path. */
    team_in_host?: boolean;
    /** The folder the app is served from (`/portal`), empty at the root. */
    base_path?: string;
    /**
     * The active team's ROUTE key (slug/uuid-aware), or null when teams are off.
     * Build app links with `useKinetixTeams().teamUrl()` rather than reading it.
     */
    team: string | number | null;
    /**
     * The active team's PRIMARY key when notifications are team-scoped
     * (matches the `team` stamp on notification payloads); null otherwise.
     */
    team_id: string | number | null;
    /** Database-mode fallback poll interval in ms (0 = polling off). */
    poll: number;
    /**
     * Bell toasts on screen at once (`kinetix.notifications.max_toasts`);
     * the rest fold into one summary toast. `0` = bell toasts off. Absent on
     * older servers (3 then).
     */
    max_toasts?: number;
    /** Laravel's app timezone — implicit timezone of naive picker values. */
    timezone?: string | null;
    /**
     * `kinetix.formats.display_timezone` resolved for the current team; null
     * when unset. `useKinetixZonedTime` shows and captures dates in it.
     */
    display_timezone?: string | null;
    sound: { enabled: boolean; path: string };
    /**
     * `reduced` stills Kinetix's JS-driven motion (transition presets,
     * auto-rotation) for everyone — see `useKinetixReducedMotion`.
     */
    motion?: 'full' | 'reduced';
    /** `kinetix.lightbox`: whether Markdown images open in the lightbox. */
    lightbox?: { markdown: boolean };
    /**
     * Palette settings the client has to agree with the endpoint on.
     * `enabled` mirrors `kinetix.spotlight.enabled`: off, the layout host
     * never loads the palette.
     */
    spotlight?: { min_chars: number; enabled?: boolean };
    /**
     * Limits the lookup endpoints enforce, so inputs can agree with them:
     * `max_length` caps a typed term (null = uncapped), `min_chars` is the
     * shortest non-empty term answered. `debounce` is the quiet typing time
     * (ms) before a lookup, `cache_ttl` (seconds) and `cache_entries` size the
     * client-side answer cache (0 = off). Absent on older servers.
     */
    search?: {
        min_chars: number;
        max_length: number | null;
        debounce?: number;
        cache_ttl?: number;
        cache_entries?: number;
    };
    /**
     * Whether the bell listens over Echo: on when
     * `kinetix.notifications.broadcast` is on, `kinetix.broadcasting.echo` is
     * filled, or `broadcasting.default` is a real driver (not `null`/`log`).
     * Off, `@laravel/echo-vue` is never loaded. Absent on older servers.
     */
    realtime?: boolean;
    broadcasting: Record<string, unknown> | null;
}

/** A toast flashed with `KinetixFlash::toast()` (or `useKinetixFlash()`). */
export interface KinetixFlashToast {
    id: string;
    type: 'success' | 'error' | 'warning' | 'info';
    message: string;
    description?: string | null;
    /** ms on screen; null = the toaster's default. */
    duration?: number | null;
}

/** An in-page alert flashed with `KinetixFlash::alert()`. */
export interface KinetixFlashAlert {
    id: string;
    title: string;
    description?: string | null;
    color: 'success' | 'danger' | 'warning' | 'info' | 'primary' | 'gray';
    variant?: 'soft' | 'outline' | 'accent' | 'solid';
    icon?: string | null;
    dismissible: boolean;
    /** Lives in the session (`keep()` / `untilDismissed()`), not the flash. */
    persistent: boolean;
    /** Session alerts only: where closing it is reported. */
    dismissUrl?: string;
}

/** What Kinetix puts under Inertia's page-level `flash.kinetix`. */
export interface KinetixFlashPayload {
    toasts?: KinetixFlashToast[];
    alerts?: KinetixFlashAlert[];
}

/**
 * Inertia shared props Kinetix relies on. Pass to `usePage<KinetixSharedProps>()`
 * to type `kinetix_config` / `kinetix_notifications` / `auth` without `as any`.
 */
export interface KinetixSharedProps {
    kinetix_config?: KinetixConfig;
    /**
     * One-shot toast flashed by a controller (`->with('kinetix_toast', …)`);
     * <KinetixToaster /> watches it. The uuid dedupes repeated messages.
     */
    kinetix_toast?: {
        type: 'success' | 'error' | 'info' | 'warning';
        message: string;
        id: string;
    } | null;
    kinetix_notifications?: KinetixNotification[];
    /** Session alerts (`keep()` / `untilDismissed()`) for <KinetixFlashAlerts>. */
    kinetix_alerts?: KinetixFlashAlert[];
    /**
     * One-shot toasts/alerts when the server's inertia-laravel has no flash
     * channel (< 2.0.16); null otherwise. `onKinetixFlash` delivers it.
     */
    kinetix_flash?: KinetixFlashPayload | null;
    /** Alert keys this user closed for good (Dismissals module); null = off. */
    kinetix_dismissals?: string[] | null;
    /** Unread badge + banner feed, so neither has to fetch on mount. */
    kinetix_announcements?: KinetixAnnouncementState | null;
    /** The setup checklist, so <KinetixOnboardingChecklist> doesn't fetch on mount. */
    kinetix_onboarding?: KinetixOnboarding | null;
    kinetix_permissions?: KinetixPermissionState;
    kinetix_impersonation?: KinetixImpersonationState;
    /** Resolved feature flags for the current scope (name → on/off). */
    kinetix_features?: Record<string, boolean>;
    /** Declared entitlements resolved to verdicts, for useKinetixEntitlement / <KinetixEntitled>. */
    kinetix_entitlements?: KinetixEntitlementsState;
    /** The billable's current plan (+ features JSON), for useKinetixPlan / <KinetixPlanFeature>. */
    kinetix_billing?: KinetixBillingState;
    /** Authorized product tours + seen ids, for <KinetixTours /> and the tours store. */
    kinetix_tours?: KinetixToursState;
    /** Supported locales + the active one, for the language switcher. */
    kinetix_locale?: KinetixLocaleState;
    /** The user's teams + switch URLs, for the team switcher. */
    kinetix_teams?: KinetixTeamsState;
    /** The presence channel for online indicators. */
    kinetix_presence?: KinetixPresenceState;
    /** Queue widget config (enabled + poll interval). */
    kinetix_queue?: KinetixQueueConfig;
    /** Health widget config (enabled + poll interval). */
    kinetix_health?: KinetixQueueConfig;
    /** Cookie consent bar config, for <KinetixCookieConsent>. */
    kinetix_cookie_consent?: KinetixCookieConsentConfig;
    /** Reports Center config (enabled + poll interval). */
    kinetix_reports_center?: KinetixQueueConfig;
    /** Confidential-fields reveal-gate state, for <KinetixConfidentialUnlock>. */
    kinetix_confidential?: KinetixConfidentialConfig;
    auth?: { user?: { id: number | string } | null };
    [key: string]: unknown;
}

/** A Help Center article summary (index cards / list). */
export interface KinetixHelpArticleSummary {
    slug: string;
    title: string;
    group: string | null;
    icon: string | null;
    excerpt: string;
    /** The language this entry is actually written in. */
    locale: string;
    /** True when that differs from the requested language (untranslated). */
    isFallback: boolean;
}

/** A rendered Help Center article with its prev/next neighbors. */
export interface KinetixHelpArticleDetail {
    slug: string;
    title: string;
    group: string | null;
    html: string;
    /** The language the rendered body is written in (for `lang`/`dir`). */
    locale: string;
    /** The language that was asked for. */
    requestedLocale: string;
    /** True when the body fell back to another language. */
    isFallback: boolean;
    /** Every language this article exists in, for the per-article switcher. */
    availableLocales: string[];
    prev: { slug: string; title: string } | null;
    next: { slug: string; title: string } | null;
}

/** A Help Center search hit. */
export interface KinetixHelpSearchResult {
    slug: string;
    title: string;
    group: string | null;
    excerpt: string;
    locale: string;
    isFallback: boolean;
}

/** One product-tour step (selector + popover content). */
export interface KinetixTourStepData {
    selector: string;
    title: string | null;
    description: string | null;
    side: string | null;
    align: string | null;
    /** What to open first: the tab/wizard step holding a field, or a tab. */
    reveal?: { field?: string; tab?: string } | null;
    /** Skip the step when its target isn't on the page. */
    optional?: boolean;
}

/** A declared product tour, matched by Inertia page component or URL pattern. */
export interface KinetixTourData {
    id: string;
    /** `Tour::version()`; bumping it shows the tour again. */
    version?: number;
    /** What "seen" is stored under: the id, or `id@v2` from version 2. */
    seenKey?: string;
    /** Inertia component pattern (`*` wildcards), e.g. `Kinetix/Posts/Index`. */
    page: string | null;
    /** URL path pattern (`*` wildcards), e.g. `/posts*`. */
    url: string | null;
    /** Auto-start on the first matching visit (vs manual-only). */
    auto: boolean;
    steps: KinetixTourStepData[];
}

/** The `kinetix_tours` Inertia share. */
export interface KinetixToursState {
    enabled: boolean;
    driver: 'local' | 'database';
    tours: KinetixTourData[];
    /** Seen tour keys (database driver; the local driver reads localStorage). */
    seen: string[];
    /** Don't auto-start in a browser driven by automation (`navigator.webdriver`). */
    skipWhenAutomated?: boolean;
}

/** How a locked feature is presented by <KinetixPlanLock>. */
export type KinetixPlanLockVariant = 'card' | 'overlay' | 'banner' | 'badge';

/** App-wide <KinetixPlanLock> defaults from `kinetix.billing.lock`. */
export interface KinetixPlanLockDefaults {
    /** Presentation used when an instance sets no `variant`. */
    variant?: KinetixPlanLockVariant;
    /** Whether locks open the upgrade modal instead of linking straight out. */
    modal?: boolean;
    /** Whether the `overlay` variant blurs the content behind the lock. */
    blur?: boolean;
    /** Plan pill shown next to the lock title (e.g. 'Pro'). Null = none. */
    badgeLabel?: string | null;
}

/**
 * Which gating layer refused an entitlement. `null` on the frontend means
 * allowed; the server sends one of these on every denial.
 */
export type KinetixDenialReason =
    | 'flag'
    | 'plan'
    | 'limit'
    | 'permission'
    | 'undefined';

/** One entitlement's resolved verdict. */
export interface KinetixEntitlementVerdict {
    allowed: boolean;
    /** Which layer refused; null when allowed. */
    reason: KinetixDenialReason | null;
    /** Units left on the usage limit; null = unlimited or no limit declared. */
    remaining: number | null;
}

/** Declared entitlements resolved for the user (`kinetix_entitlements`). */
export interface KinetixEntitlementsState {
    enabled: boolean;
    entitlements: Record<string, KinetixEntitlementVerdict>;
}

/** The billable's current plan shared via Inertia (`kinetix_billing`). */
export interface KinetixBillingState {
    enabled: boolean;
    plan: {
        slug: string;
        name: string;
        /** The plan's nested features JSON (usage limits + capability flags). */
        features: Record<string, unknown>;
    } | null;
    /** Where <KinetixPlanGate>'s upsell CTA sends users to upgrade. */
    upgradeUrl?: string | null;
    /** Defaults for the <KinetixPlanLock> upsell UI. */
    lock?: KinetixPlanLockDefaults;
}

/** Cookie consent bar config shared via Inertia. */
export interface KinetixCookieConsentConfig {
    enabled: boolean;
    cookieName?: string;
    expiryDays?: number;
    /**
     * Domain the choice is saved for (e.g. `example.com`, shared by every
     * subdomain), or null for the current host only. Ignored on a host that
     * is not under it.
     */
    domain?: string | null;
    position?: 'bottom' | 'top';
    policyUrl?: string | null;
    /** The bar's text from `cookie_consent.message`, translated; null = Kinetix's. */
    message?: string | null;
    /** Optional categories, each with a switch in the Preferences dialog. */
    categories?: KinetixCookieCategory[];
}

/** A cookie category (`cookie_consent.categories`), labels translated. */
export interface KinetixCookieCategory {
    key: string;
    label: string;
    description: string | null;
    /** Always on: the visitor can't turn it off. */
    required: boolean;
    /** Third-party services it covers, as shown. */
    services: string[];
    /** Cookie names it sets, as shown. */
    cookies: string[];
}

/**
 * `<KinetixCookieConsent>`'s props: each one overrides the config and the
 * Kinetix default for this mount (already-translated text).
 */
export interface KinetixCookieConsentProps {
    message?: string;
    policyUrl?: string | null;
    policyLabel?: string;
    acceptLabel?: string;
    declineLabel?: string;
    preferencesLabel?: string;
}

/** The visitor's saved choice. */
export interface KinetixCookieChoice {
    status: 'accepted' | 'declined' | 'custom';
    /** With `custom`: the categories allowed (required ones aside). */
    categories: string[];
}

/** A single application-health check result. */
export interface KinetixHealthCheck {
    name: string;
    label: string;
    status: string;
    message: string | null;
}

/** A live application-health snapshot from the metrics endpoint. */
export interface KinetixHealthSnapshot {
    available: boolean;
    status: 'ok' | 'warning' | 'failed' | null;
    checkedAt: string | null;
    checks: KinetixHealthCheck[];
}

/** Queue widget config shared via Inertia. */
export interface KinetixQueueConfig {
    enabled: boolean;
    poll: number;
}

/** Confidential-fields reveal-gate state, shared via Inertia. */
export interface KinetixConfidentialConfig {
    enabled: boolean;
    ttlMinutes: number;
    /** ISO timestamp the current reveal window expires at, or `null` if locked. */
    unlockedUntil: string | null;
}

/** A monitored queue and its current depth/wait. */
export interface KinetixQueueRow {
    name: string;
    connection: string | null;
    size: number;
    wait: number | null;
}

/** A failed job, for the retry/delete list. */
export interface KinetixFailedJob {
    id: number | string;
    connection: string | null;
    queue: string | null;
    name: string;
    failedAt: string | null;
}

/** A live queue-health snapshot from the metrics endpoint. */
export interface KinetixQueueSnapshot {
    horizon: boolean;
    status: 'running' | 'paused' | 'inactive' | null;
    throughput: number | null;
    recentJobs: number | null;
    failedJobs: number;
    failed: KinetixFailedJob[];
    queues: KinetixQueueRow[];
}

/** A member present on the presence channel. */
export interface KinetixPresenceUser {
    id: number | string;
    name: string;
    avatar: string | null;
}

/** Presence state shared via Inertia for <KinetixOnlineUsers>. */
export interface KinetixPresenceState {
    enabled: boolean;
    channel: string | null;
}

/** A team the user can switch to, with a ready-made switch URL. */
/** What tells a team apart besides its name (`kinetix.team_switcher.*`). */
export interface KinetixTeamIdentity {
    name: string;
    /** "AC" for "Acme Coffee": the mark when there's no logo at all. */
    initials?: string;
    /** The logo's URL (or the default logo's image), when `logo` is on. */
    logo?: string | null;
    /** The default logo's Lucide icon, for a team without a logo. */
    logoIcon?: string | null;
    /** The indicator's CSS color, when `indicator` is on. */
    accent?: string | null;
    /** A Lucide icon in place of the indicator's dot. */
    icon?: string | null;
}

export interface KinetixTeamOption extends KinetixTeamIdentity {
    id: number | string;
    /** The team's route key, as it appears in a URL (`/{key}/...`). */
    key?: number | string | null;
    url: string | null;
    current: boolean;
}

/** Team-switcher state shared via Inertia for <KinetixTeamSwitcher>. */
export interface KinetixTeamsState {
    enabled: boolean;
    teams: KinetixTeamOption[];
    current: (KinetixTeamIdentity & { id: number | string }) | null;
    createUrl: string | null;
    /** The switch route's verb: a GET visit to a POST-only route is a 405. */
    switchMethod?: 'get' | 'post' | 'put' | 'patch';
    /** The switcher's words, in the app's terms (`team_switcher.labels`). */
    labels?: { switch: string; select: string; create: string };
    /** How many teams the user belongs to; `teams` may hold fewer (`truncated`). */
    total?: number;
    /** `teams` is capped by `team_switcher.max_teams`: search for the rest. */
    truncated?: boolean;
    /** GET with `?q=` → KinetixTeamSearchResult; set only when truncated. */
    searchUrl?: string | null;
}

/** The team-switcher search endpoint's answer (`kinetix.team-switcher.search`). */
export interface KinetixTeamSearchResult {
    /** The user's own teams that match; `current` is always false (compare ids). */
    teams: KinetixTeamOption[];
    /** More teams match than the endpoint returned. */
    truncated: boolean;
}

/** A single breadcrumb item, derived from a Kinetix Resource. */
export interface KinetixBreadcrumb {
    title: string;
    href: string;
}

/**
 * A record's discreet, copyable reference (`Resource::recordReference()`):
 * `visible` is the part shown (`position` says which), `copy` the text the
 * copy button writes.
 */
export interface KinetixRecordReference {
    visible: string;
    position: 'start' | 'end' | 'full';
    label: string | null;
    copy: string;
}

/** A selectable locale: its code and native label. */
export interface KinetixLocaleOption {
    code: string;
    label: string;
}

/** Locale state shared via Inertia for <KinetixLanguageSwitcher>. */
export interface KinetixLocaleState {
    enabled: boolean;
    current: string | null;
    locales: KinetixLocaleOption[];
    /**
     * The region each language writes numbers and dates in (`es` → `es-MX`),
     * from `kinetix.locale.regions`. Read it through `useKinetixRegion()`.
     */
    regions?: Record<string, string>;
}

/** The authenticated user's resolved permissions, shared via Inertia. */
export interface KinetixPermissionState {
    enabled: boolean;
    permissions: string[];
    roles: string[];
    /** True when the user holds the super-admin role (server Gate::before bypass). */
    isSuperAdmin?: boolean;
}

export interface KinetixPermissionAbility {
    key: string;
    label: string;
    permission: string;
    /** Whether the viewer may put it on a role (what saving would accept); absent = yes. */
    grantable?: boolean;
}

/** A permission feature (resource/module) and its abilities, for the matrix UI. */
export interface KinetixPermissionFeature {
    name: string;
    label: string;
    abilities: KinetixPermissionAbility[];
    /** Optional section title for the role-management UIs. */
    group?: string | null;
}

export interface KinetixRole {
    id: number | string | null;
    name: string;
    permissions: string[];
    usersCount?: number | null;
    /** With spatie teams active: a team-NULL role visible in every team (super-admin-only to modify). */
    isGlobal?: boolean;
    /** Client-only, on CREATE: request a global (team-NULL) role — super-admin only. */
    global?: boolean;
    /** The super-admin role: every permission, though it holds none. */
    isSuperAdmin?: boolean;
    /** The name people read (`permissions.role_label`, else a preset); null = show the name readably. */
    label?: string | null;
}

/** Impersonation state shared from the server (for the banner). */
export interface KinetixImpersonationState {
    active: boolean;
    user?: { id: number | string | null; name: string | null };
}

/** Where a line stands with its provider. */
export type KinetixChannelStatus =
    | 'disconnected'
    | 'connecting'
    | 'connected'
    | 'failed';

/** How a provider links a line: scanning a QR, typing a code on the phone, or a token. */
export type KinetixChannelLinkMethod = 'qr' | 'pairing_code' | 'token';

/** A linked line — a WhatsApp number, a Telegram bot (credentials never included). */
export interface KinetixChannel {
    id: number | string;
    provider: string;
    name: string;
    status: KinetixChannelStatus;
    /** "+5215512345678", "@acme_bot" — once linked. */
    handle: string | null;
    lastError: string | null;
    connectedAt: string | null;
    lastEventAt: string | null;
    createdAt: string | null;
}

/** A provider a team can add lines with. */
export interface KinetixChannelProvider {
    key: string;
    label: string;
    methods: KinetixChannelLinkMethod[];
}

/** The phone field where a number is typed for a pairing code. */
export interface KinetixChannelPhoneField {
    /** ISO alpha-2; null = the browser's region. */
    defaultCountry: string | null;
    countries: { code: string; name: string; dial: string }[];
}

/** Linking in progress: the QR (a data URI) or pairing code, and how long it lasts. */
export interface KinetixChannelLink {
    status: KinetixChannelStatus;
    qr: string | null;
    pairingCode: string | null;
    expiresIn: number | null;
}

/** A message in an inbox conversation: from the contact (`in`), the team (`out`) or an internal `note`. */
export interface KinetixConversationMessage {
    id: number | string;
    conversationId: number | string;
    direction: 'in' | 'out' | 'note';
    /** text, image, video, audio, document, sticker, location, contact, other */
    type: string;
    body: string | null;
    status: 'received' | 'pending' | 'sent' | 'delivered' | 'read' | 'failed';
    error: string | null;
    hasMedia: boolean;
    /** An inbound file is fetched on the queue: false until it's stored. */
    mediaReady: boolean;
    mediaMime: string | null;
    mediaName: string | null;
    mediaSize: number | null;
    replyTo: {
        id: number | string;
        body: string | null;
        type: string;
        direction: 'in' | 'out' | 'note';
    } | null;
    authorName: string | null;
    sentAt: string | null;
    /** Sent by a bot (a flow, or one the provider runs), not a person. */
    bot?: boolean;
    /** Sent from the line's phone, outside the inbox. */
    fromPhone?: boolean;
    /** When it was deleted for everyone; it stays in the thread, marked. */
    deletedAt?: string | null;
    /** Client-only: a message still on its way from this browser. */
    localId?: string;
}

/** A line talking with one contact, as the inbox lists it. */
export interface KinetixConversation {
    id: number | string;
    channel: { id: number | string; provider: string; name: string };
    contactKey: string;
    contactName: string | null;
    isGroup: boolean;
    assignee: { id: number | string; name: string | null } | null;
    lastMessage: KinetixConversationMessage | null;
    lastMessageAt: string | null;
    /** The current user's unread count. */
    unread: number;
    archived: boolean;
}

/** A saved answer the team inserts in the inbox with `/shortcut`. */
/** One choice of `<KinetixSelect>` when the options' order matters. */
export interface KinetixSelectOption {
    value: string | number;
    label: string;
}

export interface KinetixQuickReply {
    id: number | string;
    /** One word, typed after `/`. */
    shortcut: string;
    /** May use {{contact.name}}, {{contact.key}}, {{agent.name}} and {{line.name}}. */
    body: string;
}

/** A line the current user answers in the inbox. */
export interface KinetixInboxChannel {
    id: number | string;
    provider: string;
    name: string;
    status: KinetixChannelStatus;
    /** Its private broadcast channel, when broadcasting is on. */
    broadcast: string | null;
}

export type KinetixInboxFilter =
    | 'all'
    | 'unread'
    | 'mine'
    | 'unassigned'
    | 'archived';

/** A node of a bot flow, as the editor saves it. */
export interface KinetixFlowNode {
    id: string;
    /** start, message, question, options, condition, set, http, delay, hours, handoff, end */
    type: string;
    position: { x: number; y: number };
    data: Record<string, unknown>;
}

/** A wire from a node's output (`sourceHandle`: next, yes, an option id…) to the next node. */
export interface KinetixFlowEdge {
    id: string;
    source: string;
    sourceHandle: string;
    target: string;
}

export interface KinetixFlowGraph {
    nodes: KinetixFlowNode[];
    edges: KinetixFlowEdge[];
}

/** A bot flow as the list shows it. */
export interface KinetixFlow {
    id: number | string;
    name: string;
    status: 'draft' | 'active' | 'inactive';
    trigger: {
        type: 'keyword' | 'first_message' | 'any_message' | 'manual';
        keywords?: string[];
        match?: 'contains' | 'exact' | 'regex';
    };
    /** The lines it runs on; null for every line. */
    channelIds: (number | string)[] | null;
    priority: number;
    /** The published version's number; null until first published. */
    version: number | null;
    /** The draft differs from what's published. */
    unpublished: boolean;
    runs: number;
    activeRuns: number;
    updatedAt: string | null;
}

/** A flow opened in the editor: its draft graph and what blocks publishing. */
export interface KinetixFlowDetail extends KinetixFlow {
    graph: KinetixFlowGraph;
    problems: { node: string | null; message: string }[];
    versions: {
        id: number | string;
        number: number;
        createdAt: string | null;
    }[];
    nodeTypes: string[];
    lines: { id: number | string; name: string; provider: string }[];
    /** Whom a handoff can assign to. */
    members: { id: number | string; name: string | null }[];
    /** The providers turned on (`whatsapp`, `telegram`…). */
    providers?: string[];
}

/** One turn of the editor's test chat. */
export interface KinetixFlowSimulation {
    entries: {
        kind: 'bot' | 'note' | 'system';
        text: string;
        options: string[];
    }[];
    state: Record<string, unknown>;
    node: string | null;
    status: string;
    path: string[];
}

/** How a published version did, per node. */
export interface KinetixFlowStats {
    version: { id: number | string; number: number } | null;
    nodes: Record<
        string,
        { entered: number; waiting: number; stopped: number; completed: number }
    >;
    runs: number;
}

/** A customer webhook endpoint (the secret is never included). */
export interface KinetixWebhookEndpoint {
    id: number | string | null;
    name: string;
    url: string;
    events: string[];
    active: boolean;
    createdAt: string | null;
}

/** A webhook delivery attempt. */
export interface KinetixWebhookLog {
    id: number | string | null;
    event: string;
    statusCode: number | null;
    success: boolean;
    attempt: number;
    createdAt: string | null;
    payload?: Record<string, unknown> | null;
    response?: string | null;
    endpointName?: string | null;
    endpointUrl?: string | null;
    /** The same for every attempt of one delivery. */
    deliveryId?: string | null;
    durationMs?: number | null;
}

/** One configurable knob of a PDF template. */
export interface KinetixPdfField {
    name: string;
    type: 'color' | 'text' | 'select' | 'toggle' | 'number';
    label: string;
    default: unknown;
    help: string | null;
    palette: string[];
    options: Record<string, string>;
    maxLength: number | null;
}

/** A registered PdfTemplate's descriptor for <KinetixPdfTemplate>. */
export interface KinetixPdfTemplateData {
    key: string;
    label: string;
    fields: KinetixPdfField[];
    settings: Record<string, unknown>;
    defaults: Record<string, unknown>;
    hasLogo: boolean;
}

/** One logged API request (kinetix.api-log middleware). */
export interface KinetixApiLog {
    id: number | string | null;
    method: string;
    path: string;
    status: number;
    durationMs: number | null;
    tokenName: string | null;
    ip: string | null;
    requestBody: Record<string, unknown> | null;
    responseBody: string | null;
    createdAt: string | null;
    /** Null when the client sent none, or it isn't being stored. */
    userAgent?: string | null;
    tokenId?: number | string | null;
    /** Also in the response's `X-Request-Id` header. */
    requestId?: string | null;
    query?: Record<string, unknown> | null;
    requestHeaders?: Record<string, unknown> | null;
}

/** One call a provider made to a messaging line's webhook. */
export interface KinetixChannelWebhookLog {
    id: number | string;
    /** The provider's name for it; null when the call was rejected or the driver doesn't say. */
    event: string | null;
    outcome: 'processed' | 'ignored' | 'rejected' | 'failed';
    statusCode: number;
    durationMs: number | null;
    /** Messages it carried, the line's own included. */
    messages: number;
    /** The class of the exception that stopped it. */
    error: string | null;
    /** When `channels.webhook_log.log_payload` is on. */
    payload: Record<string, unknown> | null;
    channelName: string | null;
    provider: string | null;
    createdAt: string | null;
}

/** One bar of `KinetixLogMetrics`: the calls from `at` until the next bar. */
export interface KinetixLogMetricsPoint {
    at: string;
    total: number;
    failed: number;
}

/** A log feed measured over a period that ends now. */
export interface KinetixLogMetrics {
    range: 'hour' | 'day' | 'week' | 'month';
    from: string;
    to: string;
    total: number;
    failed: number;
    /** Null when no call kept its duration. */
    medianMs: number | null;
    p95Ms: number | null;
    /** Oldest first, empty bars included. */
    points: KinetixLogMetricsPoint[];
}

/** What the user may open on `<KinetixDevelopers>`. */
export interface KinetixDevelopersAccess {
    tokens: boolean;
    webhooks: boolean;
    apiLogs: boolean;
    referenceUrl: string | null;
    /** The log of providers' calls to the team's messaging lines. */
    channels?: boolean;
}

/** A step shown in the <KinetixWizard> indicator. */
export interface KinetixWizardStep {
    key?: string;
    label: string;
    description?: string | null;
    icon?: string | null;
    /**
     * Accent color for this step's indicator once active/complete
     * (`success` · `danger` · `warning` · `info` · `primary` · `gray`).
     * Defaults to `primary`. `stepper` variant only.
     */
    color?: string | null;
    /** `guided` variant: offer "Skip for now" on this step. */
    skippable?: boolean;
    /** `guided` variant: the main button's text ("Continue" by default). */
    continueLabel?: string | null;
    /** `guided` variant: pass over this step (an answer made it pointless). */
    hidden?: boolean;
}

/** One answer listed by <KinetixWizardReview>. */
export interface KinetixWizardReviewItem {
    /** The key of the step that asks it. */
    key: string;
    label: string;
    /** Blank when it was skipped. */
    value?: string | null;
}

/** What a card shows besides its option's label. */
export interface KinetixOptionDetail {
    value: string;
    description?: string | null;
    icon?: string | null;
}

/**
 * Visual style of the wizard step indicator. `guided` has none: one question
 * per screen, a back arrow and a thin progress line.
 */
export type KinetixWizardVariant =
    | 'guided'
    | 'stepper'
    | 'default'
    | 'simple'
    | 'vertical'
    | 'panels'
    | 'gradient';

/**
 * How each step's indicator + label are arranged — `stepper` variant,
 * horizontal orientation only (vertical already places the label beside the
 * indicator column and is unaffected):
 * - `inline` (default): indicator + label side by side; label hidden below `sm:`.
 * - `stacked`: indicator on top, label/description centered below — always
 *   visible, truncated to one line.
 * - `tooltip`: indicator only; label/description shown in a hover/focus
 *   tooltip — the most compact option for many steps on narrow viewports.
 */
export type KinetixWizardStepLayout = 'inline' | 'stacked' | 'tooltip';

/** Per-user accessibility preferences. */
export interface KinetixAccessibility {
    reducedMotion: boolean;
    highContrast: boolean;
    textSize: 'normal' | 'large' | 'x-large';
    underlineLinks: boolean;
    enhancedFocus: boolean;
}

/** A single first-run onboarding checklist step. */
export interface KinetixOnboardingStep {
    key: string;
    title: string;
    description: string | null;
    ctaLabel: string | null;
    ctaHref: string | null;
    icon: string | null;
    completed: boolean;
    manual: boolean;
}

/** The onboarding checklist state for the current user. */
export interface KinetixOnboarding {
    steps: KinetixOnboardingStep[];
    completedCount: number;
    total: number;
    complete: boolean;
    dismissed: boolean;
}

/**
 * The announcements payload shared on every Inertia response
 * (`kinetix.announcements.share`).
 */
export interface KinetixAnnouncementState {
    unread: number;
    /** The `limit` the shared banner feed was built with. */
    bannerLimit: number;
    banner: KinetixAnnouncement[];
}

/**
 * An announcement as its author edits it — drafts and scheduled entries
 * included, which the reader feed never returns.
 */
export interface KinetixEditableAnnouncement {
    /** `null` until the entry is created. */
    id: number | string | null;
    title: string;
    body: string;
    level: string;
    /** `null` = draft; a future date = scheduled. */
    publishedAt: string | null;
    /** `null` never expires; otherwise the entry leaves the feed on its own. */
    expiresAt?: string | null;
    /** False for a notice readers must not close. */
    dismissible?: boolean;
    /** An optional button: both halves or neither. */
    actionLabel?: string | null;
    /** An app path (`/docs/x`) or an http(s) link. */
    actionUrl?: string | null;
    /** Platform-wide (visible to every team); read-only inside a team. */
    isGlobal?: boolean;
    status?: 'draft' | 'scheduled' | 'published' | 'expired';
}

/** A level editors can pick (`kinetix.announcements.levels`). */
export interface KinetixAnnouncementLevelOption {
    value: string;
    color: string;
    icon: string | null;
}

/** A product announcement ("what's new" entry). */
export interface KinetixAnnouncement {
    id: number | string | null;
    title: string;
    body: string;
    level: string;
    publishedAt: string | null;
    isNew: boolean;
    /** The level's status color, resolved server-side from config. */
    color?: string;
    /** The level's icon name; null/absent = the component's own. */
    icon?: string | null;
    /** False for a notice readers must not close. */
    dismissible?: boolean;
    actionLabel?: string | null;
    actionUrl?: string | null;
    /**
     * The body as server-sanitized HTML (rendered from Markdown); absent when
     * `announcements.markdown` is off — then `body` is shown as typed.
     */
    bodyHtml?: string | null;
}

/**
 * A calendar event. `start`/`end` are absolute-instant ISO-8601 datetimes
 * (with UTC offset) — safe to re-render in any timezone client-side.
 */
export interface KinetixCalendarEvent {
    id: number | string;
    title: string;
    start: string;
    end: string | null;
    /** True when start/end fall exactly at midnight (no meaningful time-of-day). */
    allDay: boolean;
    color: string | null;
    url: string | null;
    description: string | null;
    /** Per-event actions (edit/delete/custom) resolved via `Calendar::eventActions()`. */
    actions: KinetixAction[];
}

/** A calendar: a list of events the component lays out by month/week/day. */
export interface KinetixCalendarData {
    heading: string | null;
    events: KinetixCalendarEvent[];
    /** IANA timezone events were resolved against server-side. */
    timezone: string;
    /**
     * Encrypted write descriptor — present only when the calendar opted into
     * drag-and-drop rescheduling (`Calendar::moveable()`) or resizing
     * (`Calendar::resizable()`).
     */
    model?: string | null;
    /** Events can be dragged to another day or slot (`Calendar::moveable()`). */
    moveable?: boolean;
    /** Events can be resized by their end edge (`Calendar::resizable()`). */
    resizable?: boolean;
}

/** Which day/week/month view is active in <KinetixEventCalendar>. */
export type KinetixCalendarView = 'month' | 'week' | 'day';

/** How <KinetixEventCalendar> presents an event's details on click. */
export type KinetixCalendarEventDisplay = 'modal' | 'sheet';

/** Which edge <KinetixSheet> slides in from. */
export type KinetixSheetSide = 'top' | 'right' | 'bottom' | 'left';

/** What each <KinetixTimezonePicker> option (and its trigger) shows. */
export type KinetixTimezoneDisplay = 'name' | 'offset' | 'both';

/** A Kanban card. */
export interface KinetixKanbanCard {
    id: number | string;
    title: string;
    description: string | null;
}

/** A Kanban column (a status) with its cards. */
export interface KinetixKanbanColumn {
    key: string;
    label: string;
    color: string | null;
    cards: KinetixKanbanCard[];
}

/** A Kanban board: columns + a signed model descriptor for the move endpoint. */
export interface KinetixKanbanData {
    heading: string | null;
    columns: KinetixKanbanColumn[];
    model: string;
    /** Cards can be ordered within their column (Kanban::reorderable()). */
    reorderable?: boolean;
}

/** A saved table view — a named snapshot of the table's state. */
export interface KinetixSavedView {
    id: number | string | null;
    name: string;
    state: Record<string, unknown>;
    isDefault: boolean;
}

/** The per-user notification preference matrix (types × channels). */
export interface KinetixNotificationPreferences {
    channels: { key: string; label: string }[];
    types: {
        key: string;
        label: string;
        /** The channels the type is sent on, each with its switch. */
        channels: Record<string, boolean>;
        /** Channels delivered whatever the user chose (set in code): shown on and locked. */
        mandatory: string[];
    }[];
}

/** Who a notification route points at. */
export type KinetixNotificationAudienceType =
    | 'member'
    | 'role'
    | 'group'
    | 'eligible';

/** One routing rule: a notification type goes to an audience on some channels. */
export interface KinetixNotificationRoute {
    id: number | string;
    type: string;
    audienceType: KinetixNotificationAudienceType;
    /** A member ref (opaque `{modelType}|{key}` string), the role's id or the group's id; null for `eligible`. */
    audienceId: string | null;
    /** The audience's name; null when it no longer exists (a member who left, a deleted role). */
    audienceLabel: string | null;
    channels: string[];
}

/** A notification type a team can route, with its rules. */
export interface KinetixNotificationRoutingType {
    key: string;
    label: string;
    /** The channels the type is delivered on: the only ones a rule may use. */
    channels: string[];
    /** Channels a user cannot opt out of (set in code, never editable). */
    mandatory: string[];
    /** The ability a recipient must hold, judged when the notification is sent. */
    requires: string | null;
    routes: KinetixNotificationRoute[];
    /** Who gets the notification while the team has chosen nobody, when the app said so (translated). */
    fallback: string | null;
    /** The app names default recipients (code-defined) for the type. */
    hasFallback: boolean;
}

/**
 * A member, role or group a rule can point at. A member's `id` is an opaque
 * member ref (`{modelType}|{key}`, so a Client #5 is not a User #5): send it
 * back as is and `encodeURIComponent` it in URLs.
 */
export interface KinetixNotificationAudience {
    id: number | string;
    /** What to show: for a role, already its translated label (the role name when it has none). */
    name: string;
}

/** The response of the audiences endpoint. */
export interface KinetixNotificationAudiences {
    /** At most 200, by name, narrowed by `search`; empty with `members=0`. */
    members: KinetixNotificationAudience[];
    /** True when `members` is every match (filter locally); false when capped or skipped. */
    membersComplete: boolean;
    roles: KinetixNotificationAudience[];
    groups: KinetixNotificationAudience[];
}

/** A named group of team members. */
export interface KinetixNotificationGroup {
    id: number | string;
    name: string;
    description: string | null;
    /** The group's people who are still members of the team. */
    members: KinetixNotificationAudience[];
}

/** One person in a recipients preview. */
export interface KinetixNotificationRecipient {
    /** The person's member ref (opaque). */
    id: number | string;
    name: string;
    /** Empty for a skipped person. */
    channels: string[];
    /** Why they are left out; null for someone who would be notified. */
    reason: 'ineligible' | 'opted_out' | 'no_channels' | null;
}

/** The dry run of a type's routes: nothing is sent. */
export interface KinetixNotificationRecipients {
    recipients: KinetixNotificationRecipient[];
    /** A sample of the people left out: at most 50. */
    skipped: KinetixNotificationRecipient[];
    /** How many people were left out in all; `skipped` is only a sample of them. */
    skippedCount: number;
    /** The team has at least one rule for the type. */
    hasRules: boolean;
    /** More people than `max_recipients`: the rest would not be notified. */
    truncated: boolean;
    /** No rules apply: `recipients` are the app's default recipients. */
    fellBack: boolean;
}

/** A comment (with its threaded replies) on a commentable model. */
export interface KinetixComment {
    id: number | string | null;
    body: string;
    authorId: number | string | null;
    authorName: string | null;
    authorAvatar: string | null;
    parentId: number | string | null;
    createdAt: string | null;
    edited: boolean;
    editable: boolean;
    replies: KinetixComment[];
}

/** An active browser session (from Laravel's sessions table). */
export interface KinetixBrowserSession {
    id: string;
    ipAddress: string | null;
    browser: string;
    platform: string;
    device: 'desktop' | 'mobile' | 'tablet';
    isCurrentDevice: boolean;
    lastActive: string | null;
}

/** A user's linked OAuth identity (tokens are never included). */
export interface KinetixConnectedAccount {
    id: number | string | null;
    provider: string;
    name: string | null;
    nickname: string | null;
    email: string | null;
    avatar: string | null;
    createdAt: string | null;
}

/** An OAuth provider offered for linking / login, with its linked state. */
export interface KinetixConnectedProvider {
    key: string;
    label: string;
    icon: string | null;
    color: string | null;
    linked: boolean;
}

/** A personal access token (the plaintext value is never included). */
export interface KinetixToken {
    id: number | string | null;
    name: string;
    abilities: string[];
    lastUsedAt: string | null;
    createdAt: string | null;
    expiresAt?: string | null;
}

/** A spotlight result item. */
export interface KinetixSpotlightItem {
    type: string;
    group: string;
    title: string;
    subtitle: string | null;
    url: string | null;
    event: string | null;
    icon: string | null;
    id: number | string | null;
}

/** A group of spotlight results. */
export interface KinetixSpotlightGroup {
    label: string;
    items: KinetixSpotlightItem[];
}

/** A single activity entry from the Activity module. */
export interface KinetixActivityEntry {
    id: number | string | null;
    event: string;
    description: string | null;
    causerName: string | null;
    causerId: number | string | null;
    subjectType: string | null;
    subjectId: number | string | null;
    changes: {
        old: Record<string, unknown>;
        attributes: Record<string, unknown>;
    };
    createdAt: string | null;
    /** The app's own label for the event (`kinetix.activity.event_labels`), translated. */
    eventLabel: string | null;
}

/** The paginated activity feed response. */
export interface KinetixActivityResponse {
    data: KinetixActivityEntry[];
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

/** A settings page (metadata + its filled form) from the Settings module. */
export interface KinetixSettingsPageData {
    key: string;
    title: string;
    icon: string;
    form: {
        schema: unknown[];
        data: Record<string, unknown>;
        rules: Record<string, unknown>;
        operation: string;
    };
}

/** A provisioned member (pending/active/revoked) from the Membership module. */
export interface KinetixMemberProvision {
    id: number | string | null;
    /** Null for a member provisioned by username or phone instead. */
    email: string | null;
    username?: string | null;
    phone?: string | null;
    /** Whichever of the three identifies this member — use this for display. */
    identifier: string | null;
    name: string | null;
    role: string;
    status: 'pending' | 'active' | 'revoked';
    expired: boolean;
    activatedAt: string | null;
    expiresAt: string | null;
    /** When the member was provisioned (invited). */
    invitedAt?: string | null;
    /**
     * The temporary password or activation link to hand over — present ONLY in
     * the response that created it, and never readable again.
     */
    credential?: {
        type: 'password' | 'link';
        value: string;
        expiresAt: string | null;
    };
}

/** A pending invitation listed on the no-team page (NoTeamInvitationData). */
export interface KinetixNoTeamInvitation {
    id: number | string;
    /** The team's name; null when the team can't be read. */
    team: string | null;
    role: string;
    /** Signed link to the invitation page, where the account accepts. */
    url: string;
}

/**
 * The form a host's `MemberFields` class describes (membership.fields): the
 * provisioning form on the index, the member's current values when editing.
 */
export type KinetixMemberFieldsForm = KinetixFormActionForm;

/** Body of a member update: the role, plus the custom fields when the app has any. */
export interface KinetixMemberUpdate {
    role: string;
    fields?: Record<string, unknown>;
}

/** A role the member picker offers, with what it means. */
export interface KinetixMemberRole {
    name: string;
    /** The app's own label, for roles from its own logic (else humanized). */
    label?: string | null;
    /** What the role is for, when the app describes it. */
    description?: string | null;
    /** How many permissions it grants; null when it isn't a database role. */
    permissions: number | null;
    /** Shared by every team (team-NULL) rather than this team's own. */
    global: boolean;
}

/** What the viewer may do in the members directory. */
export interface KinetixMemberAbilities {
    provision: boolean;
    update: boolean;
    revoke: boolean;
    credentials: boolean;
}

export interface KinetixStat {
    label: string;
    value: string | number;
    description?: string;
    descriptionIcon?: string;
    descriptionColor?: 'success' | 'danger' | 'warning' | 'info' | 'gray';
    icon?: string | null;
    iconColor?: string | null;
    badge?: string | null;
    badgeColor?: string | null;
    linkLabel?: string | null;
    linkUrl?: string | null;
    chart?: number[];
}

/** A link/button action shown in a widget header. */
export interface KinetixWidgetAction {
    label: string;
    url: string;
    icon?: string | null;
}

/** A star-level row in a KinetixRatingWidget breakdown. */
export interface KinetixRatingLevel {
    level: number;
    count: number;
    pct: number;
}

/** A declared variable on a mail template. */
export interface KinetixMailVariable {
    key: string;
    label?: string | null;
    sample?: string | null;
}

/** An editable mail template. */
export interface KinetixMailTemplate {
    id?: number | string | null;
    key: string;
    name: string;
    subject: string;
    body: string;
    format: 'markdown' | 'html';
    variables: KinetixMailVariable[];
    enabled: boolean;
}

/**
 * Where mail-template test emails may go: the `test` key of the mail
 * templates index (`mail_templates.test_recipients`).
 */
export interface KinetixMailTestMeta {
    /** `self`: only the acting user's own address; `any`: any address. */
    recipients: 'self' | 'any';
    /** The acting user's own address, prefilled into the test field. */
    email: string | null;
}

/** A headline metric shown in a chart widget header. */
export interface KinetixChartMetric {
    label: string;
    value: string;
    badge?: string | null;
    badgeColor?: string | null;
}

/**
 * One series in a chart widget's `datasets` array.
 *
 * Colours accept an array because per-point palettes are valid for bar/pie
 * charts, and the index signature keeps room for extra keys a host puts in the
 * widget's open `data` payload.
 */
export interface KinetixChartDataset {
    label?: string | null;
    data: (number | string | null)[];
    borderColor?: string | string[] | null;
    backgroundColor?: string | string[] | null;
    borderWidth?: number;
    /** A status name (`success` · `danger` · `warning` · `info` · `primary` · `gray`) taking the theme's status color. */
    color?: string | null;
    [key: string]: unknown;
}

/** The `data` payload of a `chart` widget. */
export interface KinetixChartData {
    labels?: string[];
    datasets?: KinetixChartDataset[];
    chartType?: string;
    stacked?: boolean;
    /** true/false forces the legend; null/absent = auto (shown for ≥ 2 entries). */
    legend?: boolean | null;
    centerValue?: string | null;
    centerLabel?: string | null;
    metrics?: KinetixChartMetric[];
}

/**
 * One x-position in the series data handed to the chart canvas. Labels are
 * mapped to numeric indices (`x`) because a continuous scale yields NaN for
 * string categories; each series' value lands under `y_<datasetIndex>`.
 */
export interface KinetixChartPoint {
    x: number;
    label: string;
    [series: `y_${number}`]: number | string | null;
}

/** One slice of a pie/donut chart. */
export interface KinetixChartSlice {
    label: string;
    value: number | string | null;
}

/** A row in a KinetixListWidget. */
export interface KinetixListItem {
    title: string;
    subtitle?: string | null;
    icon?: string | null;
    iconColor?: string | null;
    value?: string | null;
    badge?: string | null;
    badgeColor?: string | null;
    progress?: number | null;
    url?: string | null;
}

/** A goal/quota progress widget payload. */
export interface KinetixProgressData {
    value: number;
    target: number;
    percent: number;
    display: string;
    caption?: string | null;
    color: string;
    ring: boolean;
}

export interface KinetixWidget {
    id: string;
    type:
        | 'stats'
        | 'chart'
        | 'table'
        | 'custom'
        | 'list'
        | 'rating'
        | 'hero'
        | 'progress'
        | 'queue-stats'
        | 'health-status';
    title?: string;
    description?: string;
    columnSpan: number | string | Record<string, number | string>;
    sort: number;
    headerActions?: KinetixWidgetAction[];
    data: any;
}

export interface KinetixWidgetsGridData {
    columns: number | Record<string, number>;
    gap: number | string | Record<string, number | string>;
    /** `masonry` ignores each widget's `columnSpan` — one widget per column, packed by height. */
    layout: 'grid' | 'masonry';
    /** `grid-auto-flow: dense` — only applies to `layout: 'grid'`. */
    dense: boolean;
    /** Number of masonry columns (only used when `layout === 'masonry'`) — distinct from `columns`. */
    masonryColumns: number | Record<string, number>;
    widgets: KinetixWidget[];
}

export interface KinetixTableColumn {
    name: string;
    label: string;
    isSearchable: boolean;
    isSortable: boolean;
    alignment: 'left' | 'center' | 'right';
    isToggleable: boolean;
    isToggledHiddenByDefault: boolean;
    type: string;
    isBadge?: boolean;
    isConfidential?: boolean;
    hasSummary?: boolean;
    view?: string | null;
}

export interface KinetixTableFilter {
    name: string;
    label: string;
    default: any;
    type:
        | 'checkbox'
        | 'select'
        | 'ternary'
        | 'multi-select'
        | 'date'
        | 'datetime'
        | 'date-range'
        | 'number-range'
        | 'month'
        | 'year'
        | 'week'
        | 'address'
        | 'form';
    /** value → label, or a list when the order matters (integer-like keys). */
    options?: Record<string, string> | KinetixSelectOption[];
    useCalendar?: boolean;
    numberOfMonths?: number;
    locale?: string | null;
    weekdayFormat?: 'narrow' | 'short' | 'long' | null;
    fixedWeeks?: boolean;
    minValue?: string | null;
    maxValue?: string | null;
    minuteStep?: number;
    hour12?: boolean | null;
    /** Date/time pickers: commit only via the Apply button (draft until then). */
    confirm?: boolean;
    /** DatePicker: show a Today shortcut in the popover footer. */
    showToday?: boolean;
    /** DatePicker: whether picking a date closes the popover (default true). */
    closeOnSelect?: boolean;
    /**
     * Date filters: the IANA zone picked dates are read in (the reader's),
     * which the Today/Now/This-week presets read the clock in.
     */
    timezone?: string | null;
    isSearchable?: boolean;
    searchToken?: string | null;
    /** MultiSelectFilter: a "Select all" checkbox above the options. */
    isBulkToggleable?: boolean;
    weekStartsOn?: number | null;
    /** FormFilter: serialized form fields rendered inside the filter. */
    schema?: unknown[];
}

export interface KinetixTableRecord {
    id: string | number;
    values: Record<string, any>;
    icons: Record<string, string | null>;
    iconColors: Record<string, string>;
    badgeColors: Record<string, string>;
    progress: Record<string, number | null>;
    progressColors: Record<string, string>;
    viewProps: Record<string, Record<string, any>>;
    descriptions: Record<
        string,
        { text: string | null; position: 'above' | 'below' }
    >;
    recordUrl: string | null;
    /** Open `recordUrl` in a new tab (Table::openRecordUrlInNewTab() or the inferred action's own flag). */
    recordUrlInNewTab?: boolean;
    /** Name of the row action a click runs when there is no `recordUrl`; resolved from `actions`. */
    recordAction?: string | null;
    actions?: KinetixAction[];
    /** Stable key of the group this row belongs to (Table::group active). Null/absent when ungrouped. */
    groupKey?: string | number | null;
    /** Human-readable header title for this row's group. Null/absent when ungrouped. */
    groupLabel?: string | null;
}

/** What a lightbox item shows; `auto` reads the URL's extension. */
export type KinetixLightboxItemType = 'auto' | 'image' | 'pdf' | 'other';

/** One item of a KinetixLightbox gallery. */
export interface KinetixLightboxItem {
    url: string;
    type?: KinetixLightboxItemType | string | null;
    /** Small version for the thumbnail strip and the placeholder while `url` loads. */
    thumbnail?: string | null;
    alt?: string | null;
    caption?: string | null;
    description?: string | null;
    /** Where the download button points (defaults to `url`); `false` hides it. */
    downloadUrl?: string | false | null;
    downloadLabel?: string | null;
    /** The element it was opened from: the image zooms out of it and back into it. */
    origin?: Element | null;
}

/** Toolbar buttons a KinetixLightbox can show (close is always there). */
export type KinetixLightboxToolbarButton =
    | 'zoom'
    | 'rotate'
    | 'slideshow'
    | 'fullscreen'
    | 'download'
    | 'open'
    | 'thumbnails';

/** Behaviour of a KinetixLightbox, settable per instance, per host or per call. */
export interface KinetixLightboxOptions {
    loop?: boolean;
    toolbar?: KinetixLightboxToolbarButton[];
    thumbnails?: boolean | 'auto';
    zoom?: boolean;
    maxZoom?: number;
    closeOnBackdrop?: boolean;
    swipeToClose?: boolean;
    animation?: 'zoom' | 'fade' | 'none';
    preload?: boolean;
    /** Milliseconds each item shows during a slideshow. */
    slideshowInterval?: number;
    /** Start the slideshow on open (never under reduced motion). */
    autoplay?: boolean;
}

/**
 * The `kinetix:preview` window event's detail. The single-file shape
 * (`url`/`type`/`label`/…) and the gallery shape (`items` + `index`) are both
 * accepted; `options` overrides the host's defaults for that one opening.
 */
export interface KinetixPreviewDetail {
    url?: string | null;
    type?: string | null;
    label?: string | null;
    downloadUrl?: string | null;
    downloadLabel?: string | null;
    origin?: Element | null;
    items?: KinetixLightboxItem[];
    index?: number;
    options?: KinetixLightboxOptions;
}

/** One entry in a KinetixMediaLibrary value (an ordered array of these). */
export interface KinetixMediaItem {
    id?: number | string | null;
    path?: string | null;
    url: string;
    name: string;
    size?: number | null;
    mime?: string | null;
    thumb?: string | null;
}

/**
 * The column slice a cell renderer needs. Narrower than `KinetixTableColumn`
 * (which also carries table-level concerns like sorting and toggling) and
 * additionally carries the per-type rendering options.
 */
export interface KinetixTableCellColumn {
    name: string;
    label: string;
    type: string;
    isBadge?: boolean;
    alignment?: 'left' | 'center' | 'right' | null;
    isCircular?: boolean;
    isPreviewable?: boolean;
    /** Previewable images of the column browse as one gallery. */
    isPreviewGallery?: boolean;
    size?: number | string | null;
    isCopyable?: boolean;
    isConfidential?: boolean;
    /** value → label, or a list when the order matters (integer-like keys). */
    options?: Record<string, string> | KinetixSelectOption[] | null;
    inputType?: string | null;
    placeholder?: string | null;
    numberConfig?: Record<string, unknown> | null;
    view?: string | null;
    /** Static hover tooltip (title attribute). */
    tooltip?: string | null;
    /** TextColumn: render the value as (trusted) HTML. */
    isHtml?: boolean | null;
    /** TextColumn: allow multi-line wrapping. */
    wrap?: boolean | null;
    /** TextColumn: open the per-record cell link in a new tab. */
    openUrlInNewTab?: boolean | null;
}

/** A per-column description rendered above or below a cell's value. */
export interface KinetixTableCellDescription {
    text: string | null;
    position: 'above' | 'below';
}

/** The record slice a cell renderer reads, keyed by column name. */
export interface KinetixTableCellRecord {
    id: string | number;
    values: Record<string, any>;
    descriptions: Record<string, KinetixTableCellDescription | null>;
    icons: Record<string, string | null>;
    iconColors: Record<string, string | null>;
    badgeColors: Record<string, string | null>;
    progress: Record<string, number | null>;
    progressColors: Record<string, string | null>;
    viewProps: Record<string, Record<string, any>>;
    /** Per-column cell links (TextColumn::url()). */
    urls?: Record<string, string | null>;
}

export interface KinetixPageData {
    heading?: string;
    description?: string;
    /** Actions in the page header */
    headerActions: KinetixAction[];
    /** Actions in the page footer */
    footerActions: KinetixAction[];
    /** Pin the footer bar to the bottom of the scroll container */
    stickyFooter: boolean;
}

export interface KinetixImportColumn {
    name: string;
    label: string;
    isRequired: boolean;
    guesses: string[];
}

export interface KinetixImportOptions {
    delimiter: string;
    enclosure: string;
    skipLines: number;
    hasHeader: boolean;
    /** What to do with existing records (sent on start only) */
    mode?: KinetixImportModeValue | null;
}

/**
 * Optional `meta` on a lookup response (forms search, relation picker):
 * `below_min` = the term was shorter than `min_chars` and nothing was searched,
 * `timed_out` = the query hit the server's time budget (the options are
 * empty and the answer is not worth keeping). A lookup 429 carries
 * `code: 'throttled'` (rate limit) or `code: 'busy'` (concurrency slot) and a
 * `retry_after` in seconds; both mean "try again shortly".
 */
export interface KinetixLookupMeta {
    below_min?: boolean;
    min_chars?: number;
    timed_out?: boolean;
}

/** One choice of a select or combobox; a list of these keeps its order. */
export interface KinetixOption {
    value: string;
    label: string;
}

/** An AddressPicker value (`stateId` / `cityId` / `neighborhoodId` in locations mode). */
export interface KinetixAddress {
    line1?: string | null;
    line2?: string | null;
    neighborhood?: string | null;
    city?: string | null;
    state?: string | null;
    postalCode?: string | null;
    country?: string | null;
    stateId?: string | null;
    cityId?: string | null;
    neighborhoodId?: string | null;
}

/** A page of states, cities or neighborhoods from the locations endpoint. */
export interface KinetixLocationList {
    options: KinetixOption[];
    /** The whole set (filter it locally) rather than the first page of it */
    complete: boolean;
}

/** A neighborhood (colonia, barrio…) and the postal code it uses. */
export interface KinetixNeighborhoodOption extends KinetixOption {
    postalCode: string;
}

/** What a postal code tells: its state and city, and the neighborhoods it serves. */
export interface KinetixPostalCodeMatch {
    /** Null when the code spans more than one. */
    state: KinetixOption | null;
    city: KinetixOption | null;
    neighborhoods: KinetixNeighborhoodOption[];
}

/** A MapPicker's value: a point and, when the field has one, its radius in meters. */
export interface KinetixGeoPoint {
    latitude: number;
    longitude: number;
    radius: number | null;
}

/** A place the geocode endpoint found. */
export interface KinetixPlace {
    label: string;
    latitude: number;
    longitude: number;
}

/** A MapPicker's `mapConfig` (MapPicker::toData()). */
export interface KinetixMapFieldConfig {
    driver: 'leaflet' | 'google' | 'mapbox' | 'maplibre';
    /** The driver's public settings (tiles, browser key, `pk.` token, style). */
    settings: Record<string, unknown>;
    /** Where the map opens while empty: [latitude, longitude]. */
    center: [number, number];
    zoom: number;
    /** The zoom a placed point is shown at. */
    pointZoom: number;
    height: number;
    /** Signed token for the geocode endpoint; null = no address search. */
    geocodeToken: string | null;
    searchable: boolean;
    /** Sibling fields "Locate from the address" reads. */
    geocodeFrom: string[];
    myLocation: boolean;
    /** Meters a device's location may be off before the pin is called approximate; null = never. */
    preciseWithin?: number | null;
    radius: {
        min: number;
        max: number;
        step: number;
        default: number | null;
    } | null;
}

export type KinetixImportModeValue = 'create' | 'upsert' | 'update' | 'replace';

export interface KinetixImportMode {
    value: KinetixImportModeValue;
    label: string;
    /** What the mode does to the records already there */
    description: string;
    /** It deactivates records — the dialog warns */
    destructive: boolean;
}

export interface KinetixImportPreview {
    /** The file's source columns */
    headers: string[];
    /** Sample rows only — capped at settings.previewRows */
    rows: (string | null)[][];
    /** The importer's target columns */
    columns: KinetixImportColumn[];
    options: KinetixImportOptions;
    settings: KinetixImportSettings;
    /** Map of target column name => source header index (or null) */
    autoMapping: Record<string, number | null>;
    /** Every column matched a header and every header was claimed */
    isExactMatch: boolean;
    fileToken: string;
    /** Data rows in the file (a cheap count, not a parse) */
    totalRows: number;
}

export interface KinetixImportSettings {
    /** Whether the sample-data table renders at all */
    hasPreview: boolean;
    /** Data rows sampled (also the reader's row ceiling) */
    previewRows: number;
    /** Source columns shown before the rest collapse (0 = no cap) */
    previewColumns: number;
    /** 'auto' | 'modal' | 'fullscreen' | 'sheet' */
    layout: string;
    /** Column count above which 'auto' goes full screen */
    fullscreenThreshold: number;
    /** Upload ceiling in kilobytes */
    maxUploadSize: number;
    /** Template filename, or null when the importer offers none */
    template?: string;
    /** What to do with existing records (empty = the importer offers no modes; one = applied without a choice) */
    modes?: KinetixImportMode[];
    /** The preselected mode (null when the importer has none) */
    defaultMode?: KinetixImportModeValue | null;
}

export interface KinetixInfolistEntry {
    type:
        | 'text'
        | 'icon'
        | 'image'
        | 'color'
        | 'section'
        | 'grid'
        | 'fieldset'
        | 'tabs'
        | 'tab'
        | 'key-value'
        | 'repeatable';
    name?: string;
    label?: string;
    columnSpan: number | string | Record<string, number | string>;
    state?: any;
    placeholder?: string;
    icon?: string | null;
    color?: string | null;
    url?: string | null;
    openUrlInNewTab: boolean;
    isBadge?: boolean | null;
    isCopyable?: boolean | null;
    isCircular?: boolean | null;
    isPreviewable?: boolean | null;
    isConfidential?: boolean | null;
    size?: number | string | null;
    isInline: boolean;
    extraAttributes?: Record<string, string> | null;
    // Layout components
    schema?: KinetixInfolistEntry[] | null;
    heading?: string | null;
    description?: string | null;
    columns?: number | Record<string, number> | null;
    actions?: KinetixAction[];
    /** KeyValueEntry — optional column headers. */
    keyLabel?: string | null;
    valueLabel?: string | null;
    /** RepeatableEntry — each item's serialized entries + optional grid cols. */
    repeatableItems?: KinetixInfolistEntry[][] | null;
    gridColumns?: number | null;
    /** Tabs — the query param the open tab persists in (null = not persisted). */
    queryParam?: string | null;
    /** Tab — its key in that param (`?tab=security`). */
    urlKey?: string | null;
}

export interface KinetixInfolistData {
    schema: KinetixInfolistEntry[];
    /** Column count, or a breakpoint map (default/sm/md/lg/xl/2xl). */
    columns: number | Record<string, number>;
    operation: string;
}

export interface KinetixTableData {
    heading: string | null;
    description: string | null;
    poll: string | null;
    isStriped: boolean;
    model: string;
    columns: KinetixTableColumn[];
    filters: KinetixTableFilter[];
    recordActions: KinetixAction[];
    toolbarActions: KinetixAction[];
    bulkActions: KinetixAction[];
    footerActions?: KinetixAction[];
    records: KinetixTableRecord[];
    isPaginated: boolean;
    paginationPageOptions: number[];
    pagination: {
        perPage: number;
        /** Present in every mode — prefer it over comparing currentPage/lastPage. */
        hasMore: boolean;
        /** Null in cursor mode: a cursor has no page number. */
        currentPage: number | null;
        /** Null in simple and cursor modes — no COUNT(*) is run. */
        total: number | null;
        /** True when `total` came from a cached count: show "about N". */
        totalIsApproximate?: boolean;
        /** Null in simple and cursor modes. */
        lastPage: number | null;
        /** Null in cursor mode — a seek has no offsets to report. */
        from: number | null;
        to: number | null;
        /** Opaque seek positions; only cursor mode sets them. */
        nextCursor: string | null;
        prevCursor: string | null;
        /** Cursor mode has no page number, so "can I go back" is explicit. */
        onFirstPage: boolean | null;
    } | null;
    /**
     * The list query ran past its time budget: `records` is empty and
     * `pagination` null. The table shows a retry instead of an empty state.
     */
    timedOut?: boolean;
    state: {
        search: string;
        sort: string;
        direction: 'asc' | 'desc';
        filters: Record<string, any>;
        perPage: number;
    };
    queryPrefix: string;
    stickyActions?: boolean;
    summaries?: Record<string, KinetixSummary[]>;
    hasSummaries?: boolean;
    /** KPI cards rendered above the table (Table::stats()). */
    stats?: KinetixTableStat[];
    reorderable?: boolean;
    savedViewsKey?: string | null;
    /** Toolbar arrangement: 'auto' (container-adaptive) | 'inline' | 'stacked'. */
    toolbarLayout?: 'auto' | 'inline' | 'stacked';
    /** When true, all rows are shipped and a TanStack renderer handles interactions client-side. */
    clientSide?: boolean;
    /** In-table modal CRUD wiring (simple resources). Null/absent = disabled. */
    recordModals?: KinetixRecordModals | null;
    /** Custom empty state (heading/description/icon/CTAs). Null = default text. */
    emptyState?: KinetixTableEmptyState | null;
    /** Signed descriptor for server-side (BulkAction) bulk actions. Null = none. */
    bulkDescriptor?: string | null;
    /** Signed descriptor for server-side (FormAction) record/toolbar actions. Null = none. */
    formActionDescriptor?: string | null;
    /** Row-grouping definitions offered for this table (Table::groups()). Empty = disabled. */
    groups?: KinetixTableGroup[];
    /** Column of the group active on load (Table::defaultGroup() / `?group=`). Null = ungrouped. */
    defaultGroup?: string | null;
    /** Aggregates (stats + summaries) deferred off first paint; fetched from
     *  kinetix.tables.aggregates via `aggregatesDescriptor`. */
    deferStats?: boolean;
    aggregatesDescriptor?: string | null;
    /**
     * Fewest characters before the toolbar search reloads the table
     * (`Table::searchMinLength()`); 0 = every keystroke. Clearing the box
     * always reloads.
     */
    searchMinLength?: number;
}

/** One row-grouping definition (Table::groups()). */
export interface KinetixTableGroup {
    /** Column the group buckets by — also its stable identity. */
    column: string;
    /** Human-readable label for the group as a whole. */
    label: string;
    /** Whether the frontend may collapse/expand this group's rows. */
    collapsible: boolean;
}

/**
 * Drives the in-table create/edit/view modals for a "simple" resource table.
 * The `token` is a signed { model, resource } descriptor sent with every
 * resolve/store/update/destroy request. See Table::recordModals() (PHP).
 */
export interface KinetixRecordModals {
    enabled: boolean;
    token: string;
    /** 'server' fetches a fresh record; 'row' prefills the edit form from the loaded row. */
    source: 'server' | 'row';
    hasForm: boolean;
    hasInfolist: boolean;
    /** Blueprint form DTO for an instant create modal (no round-trip). */
    createForm?: Record<string, any> | null;
    /**
     * 'resource' → the simple-resource record endpoint; 'relation' → the
     * relation-manager record endpoint (CRUD bound to the parent record).
     */
    scope?: 'resource' | 'relation';
    /**
     * Width of the create/edit modal (Tailwind max-width step, `2xl` when
     * null). The view modal takes it too when it is wider than its `3xl`.
     */
    width?:
        | 'sm'
        | 'md'
        | 'lg'
        | 'xl'
        | '2xl'
        | '3xl'
        | '4xl'
        | '5xl'
        | '6xl'
        | '7xl'
        | null;
}

/** A computed column summary (sum/average/count/range/custom). */
export interface KinetixSummary {
    label: string | null;
    value: string;
}

/**
 * One KPI card above a table. The value is aggregated and formatted server-side
 * (see Table::stats() / TableStat in PHP), so the card only lays it out.
 */
export interface KinetixTableStat {
    label: string;
    value: string;
    icon?: string | null;
    color?: string;
    description?: string | null;
    descriptionIcon?: string | null;
    /** Renders the description as a colored trend chip (success/danger/…). */
    descriptionColor?: string | null;
    /** Sparkline series, tinted by descriptionColor (falls back to color). */
    chart?: number[];
    url?: string | null;
}

export interface KinetixRelationManagerData {
    title: string;
    relationship: string;
    /** Null while a lazy manager is deferred — only the tab stub shipped. */
    table: KinetixTableData | null;
    /** Badge next to the title / on the tab (e.g. a record count). */
    badge?: number | string | null;
    /** Kinetix status color for the badge (primary, gray, success…). */
    badgeColor?: string | null;
    /** Signed attach/detach descriptor (BelongsToMany managers only). */
    descriptor?: string | null;
    /**
     * Serialized pivot form the attach modal renders below the record picker
     * (AttachAction::form()).
     */
    attachForm?: Record<string, any> | null;
    /**
     * A lazy manager whose table hasn't been loaded yet: the frontend
     * requests the full payload by revisiting with `?relation=`.
     */
    deferred?: boolean;
    /** Translated group label — managers sharing it render as ONE tab. */
    group?: string | null;
    /** The group's stable `?relation=` key (raw label, slugged). */
    groupKey?: string | null;
    /** The section shows a collapse toggle wherever its heading renders. */
    collapsible?: boolean;
    /** Start collapsed. */
    collapsed?: boolean;
}

export interface KinetixTableEmptyState {
    heading?: string | null;
    description?: string | null;
    /** Lucide icon name (shared resolveIcon map). */
    icon?: string | null;
    /** CTA actions rendered under the text (e.g. a Create modal action). */
    actions: KinetixAction[];
}

export interface KinetixPlanData {
    id: number | string | null;
    name: string;
    slug: string;
    description: string | null;
    monthlyPrice: number | null;
    yearlyPrice: number | null;
    features: Record<string, any>;
    highlightedFeatures: string[];
    isFeatured: boolean;
    isFree: boolean;
    sortOrder: number;
    trialDays: number | null;
    /**
     * The cycle whose price here is the one this billable signed up at, not
     * the one the plan sells at now. Null: both are today's.
     */
    keptPriceCycle?: 'monthly' | 'yearly' | null;
}

export interface KinetixPaymentMethod {
    id: string;
    brand: string;
    last4: string;
    expMonth: number;
    expYear: number;
}

export interface KinetixInvoice {
    id: string;
    date: string;
    total: string;
    status: string;
    url: string;
}

export interface KinetixSubscriptionData {
    active: boolean;
    onGracePeriod: boolean;
    status: string | null;
    endsAt: string | null;
    stripePrice: string | null;
    onTrial: boolean;
    trialEndsAt: string | null;
    onGenericTrial: boolean;
    /** The trial plan's slug. */
    trialPlan: string | null;
    /** The trial plan's name, as the page says it. */
    trialPlanName?: string | null;
}

/** What the viewer may do on the billing page (mirrors BillingAbilitiesData). */
export interface KinetixBillingAbilities {
    view: boolean;
    manage: boolean;
}

/** One metered usage dimension (API calls, seats, storage, …) for <KinetixUsageMeters>. */
export interface KinetixUsageMetricData {
    key: string;
    label: string;
    used: number;
    limit: number | null;
    percent: number;
    display: string;
    unit: string | null;
    color: string;
    overLimit: boolean;
}

/** A registered `Report` type, for <KinetixReportLauncher>. */
export interface ReportTypeData {
    token: string;
    label: string;
    description: string | null;
    format: string;
    /** The form asked before a run (`Report::parameterSchema()`); null when none. */
    parameters?: KinetixFormActionForm | null;
}

/**
 * `GET {prefix}/report-runs`: the runs table plus whether any of the listed
 * runs is still pending or running (the client slows its polling when not).
 */
export interface KinetixReportRunsPayload extends KinetixTableData {
    hasActive: boolean;
}

/**
 * `GET {prefix}/export-runs` (export history): the member's exports as a
 * table plus whether one is still pending or running.
 */
export interface KinetixExportRunsPayload extends KinetixTableData {
    hasActive: boolean;
}

/** A recurring/scheduled report definition, for <KinetixReportSchedules>. */
export interface ReportScheduleData {
    id: number | string;
    reportClass: string;
    reportLabel: string;
    frequency: string;
    parameters: Record<string, unknown> | null;
    enabled: boolean;
    nextRunAt: string | null;
    lastRunAt: string | null;
    notifyOnCompletion: boolean;
}

// --- Docs ---------------------------------------------------------------------

/** A link to another docs page (previous / next). */
export interface KinetixDocsLink {
    title: string;
    url: string;
}

export interface KinetixDocsSection {
    key: string;
    title: string;
    url: string;
    active: boolean;
}

/** A section's pages under one front matter `group` ('' = ungrouped). */
export interface KinetixDocsNavGroup {
    title: string;
    pages: Array<{ title: string; url: string; active: boolean }>;
}

export interface KinetixDocsPage {
    /** '' for a section's landing page. */
    slug: string;
    title: string;
    description: string;
    group: string;
    html: string;
    /** `method`: the HTTP method of an API reference's endpoint. */
    toc: Array<{ level: number; id: string; text: string; method?: string }>;
    /** `reference`: an API's endpoints, with the code beside the text. */
    layout?: 'article' | 'reference';
    /** The language the page is written in. */
    locale: string;
    /** Served in the fallback language: no translation yet. */
    fallback: boolean;
    updatedAt: string | null;
    editUrl: string | null;
    /** An API reference with its console on. */
    console?: KinetixDocsConsole | null;
}

/** Trying an API reference's endpoints from their page. */
export interface KinetixDocsConsole {
    /** The page's request forms, by the endpoint's id. */
    url: string;
    /** Changes with who is signed in and their team; '' for nobody. */
    reader: string;
    /** Whether the reader can make a token here. */
    tokens: boolean;
    /** The team such a token acts on; null when tokens have none. */
    team: string | null;
    /** The app's Developers page, for whoever is signed in. */
    developersUrl: string | null;
}

/** An endpoint as a form to fill in and send. */
export interface KinetixDocsRequestForm {
    title: string;
    method: string;
    baseUrl: string;
    /** With its variables: `/products/{product}`. */
    path: string;
    headers: Record<string, string>;
    parameters: {
        in: 'path' | 'query' | 'header';
        name: string;
        type: string;
        required: boolean;
        description: string;
        options: string[];
        value: string;
        /** The document's example. */
        hint: string;
    }[];
    body: {
        type: 'json' | 'multipart' | 'form';
        json: string | null;
        fields: { name: string; value: string }[];
        files: string[];
    } | null;
    auth: {
        type: 'bearer' | 'basic' | 'key';
        in: 'header' | 'query';
        name: string;
    } | null;
}

/** A file of an API reference: a Postman collection or an OpenAPI document. */
export interface KinetixDocsDownload {
    format: 'postman' | 'openapi';
    url: string;
}

/** The `docs` prop DocsController hands the host's docs page. */
export interface KinetixDocsPayload {
    sections: KinetixDocsSection[];
    /** `downloads`: an API reference's files, on each of its pages. */
    section: { key: string; title: string; downloads?: KinetixDocsDownload[] };
    navigation: KinetixDocsNavGroup[];
    page: KinetixDocsPage;
    previous: KinetixDocsLink | null;
    next: KinetixDocsLink | null;
    searchUrl: string;
    meta: { title: string; description: string; url: string };
}

/** One page in the docs search index. */
export interface KinetixDocsSearchEntry {
    section: string;
    sectionTitle: string;
    slug: string;
    title: string;
    group: string;
    url: string;
    headings: Array<{ id: string; text: string }>;
    text: string;
}

/**
 * One section in `<KinetixSectionNav>` / `<KinetixSettingsLayout>`. `href` is
 * a URL or a `{ url }` route object; `icon` is a registered icon name or a
 * component. `active` overrides the match against the current URL.
 */
export interface KinetixSectionNavItem {
    title: string;
    href: string | { url: string };
    icon?: string | Component | null;
    active?: boolean;
}

/** The detail behind a field's help icon: `->help()` and `->helpStates()`. */
export interface KinetixFieldHelpData {
    title?: string | null;
    /** Safe HTML from the server: never put a reader's text here. */
    html?: string | null;
    /** What happens while a toggle is on, and while it's off. */
    on?: string | null;
    off?: string | null;
    onLabel?: string | null;
    offLabel?: string | null;
    url?: string | null;
    urlLabel?: string | null;
    /** A name from the icon registry. */
    icon?: string | null;
    side: 'top' | 'right' | 'bottom' | 'left';
    width: 'sm' | 'md' | 'lg';
    /** Whether the mouse over the icon opens it too. */
    hover: boolean;
}
