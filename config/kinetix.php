<?php

declare(strict_types=1);

use Happones\Kinetix\Channels\Drivers\TelegramDriver;
use Happones\Kinetix\Channels\Drivers\WhatsAppDriver;

/*
|--------------------------------------------------------------------------
| Kinetix configuration: the full reference
|--------------------------------------------------------------------------
|
| Your app's config/kinetix.php needs only the values you change: Kinetix
| merges it over this file key by key (a list replaces the default list
| whole). Each section names its page of the docs at
| https://happones.github.io/kinetix/.
|
| Conventions used below:
| - A module is off until its `enabled` is true.
| - A module's `teams`: true/false scopes it per team (empresa); null follows
|   the global `teams` switch.
| - Throttles are 'attempts,minutes' per user; false turns the limit off.
| - Callbacks are [Class::class, 'method'] or an invokable class-string.
|   Never a closure: it makes `php artisan config:cache` fail.
|
*/

return [

    // ── Tenancy ──────────────────────────────────────── docs: team-switcher
    'tenancy' => [
        // Teams on subdomains (acme.example.com): the team column matched
        // against the host. null = the team comes from the route.
        'subdomain' => env('KINETIX_TENANCY_SUBDOMAIN', null),

        // Apex domain whose subdomains carry the team's route key: team routes
        // register on `{current_team}.{domain}` instead of a path prefix.
        // null = team in the path.
        'domain' => env('KINETIX_TENANCY_DOMAIN'),

        // Route parameters that carry the team besides `{current_team}`; the
        // user must belong to it or the request answers 404. Set [] when your
        // own `{team}` names something else (a public client link).
        'team_parameters' => ['team'],
    ],

    // ── Filesystem ───────────────────────────────────────────── docs: forms
    'filesystem' => [
        // User-facing files meant to be linked (FileUpload, ImageColumn).
        'disk' => env('KINETIX_FILESYSTEM_DISK', 'public'),

        // Generated files (exports, imports, reports, GDPR dumps). Keep it
        // private: on a public disk they are served at a guessable URL.
        'private_disk' => env('KINETIX_FILESYSTEM_PRIVATE_DISK', 'local'),

        // Size ceiling (KB) for a FileUpload that declares no maxSize().
        'upload_max_size' => env('KINETIX_UPLOAD_MAX_SIZE', 12288),

        // Per-user upload folders: one user can't name (or delete) another's file.
        'scope_uploads_by_user' => env('KINETIX_SCOPE_UPLOADS_BY_USER', true),

        // null keeps each disk's default; 'private' stores uploads privately
        // and serves every Kinetix image through a temporary signed URL.
        'visibility' => env('KINETIX_FILESYSTEM_VISIBILITY'),

        // Minutes a temporary URL lives (reused for half of it, so it caches).
        'temporary_url_ttl' => env('KINETIX_TEMPORARY_URL_TTL', 30),

        'upload_throttle' => env('KINETIX_UPLOAD_THROTTLE', '60,1'),

        // Team folders too: a file uploaded in one team can't be attached in another.
        'teams' => null,

        // Refused by a FileUpload without accept(): anything a browser would
        // run from your origin. A field's own accept() overrides the list.
        'upload_blocked_extensions' => [
            'html', 'htm', 'xhtml', 'shtml', 'svg', 'xml', 'xsl',
            'js', 'mjs', 'cjs', 'jsx', 'vue',
            'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'phps',
            'swf', 'jar', 'hta', 'htaccess',
        ],
    ],

    // ── Scheduled maintenance ──────────────────────────── docs: scheduling
    // Kinetix puts each enabled module's maintenance commands on the app's
    // scheduler (needs `schedule:run`). The activity prune waits for its switch.
    'schedule' => [
        'enabled'        => env('KINETIX_SCHEDULE', true),
        'activity_prune' => env('KINETIX_SCHEDULE_ACTIVITY_PRUNE', false),

        // When `kinetix:reports:send` emails the daily, weekly (Mondays) and
        // monthly (the 1st) reports, in the app's timezone.
        'reports_at' => env('KINETIX_SCHEDULE_REPORTS_AT', '06:00'),
    ],

    // ── Exports ─────────────────────────────────────── docs: import-export
    'exports' => [
        // Minutes an export / GDPR download link stays valid (bound to its
        // user). null = no expiry, not recommended.
        'download_ttl' => env('KINETIX_EXPORT_DOWNLOAD_TTL', 1440),

        'start_throttle' => '10,1',

        // Daily `kinetix:exports:prune` (see `schedule`): drops files no link
        // can open any more, and expired history runs.
        'auto_prune' => env('KINETIX_EXPORTS_AUTO_PRUNE', true),

        // One row per export: list, re-download, retry, cancel. Needs the
        // kinetix-exports-migrations tag.
        'history' => [
            'enabled'        => env('KINETIX_EXPORT_HISTORY', false),
            'retention_days' => env('KINETIX_EXPORT_HISTORY_RETENTION_DAYS', 7),
        ],
    ],

    // ── Imports ─────────────────────────────────────── docs: import-export
    // The preview streams only `preview_rows` rows, never the whole file.
    // Each importer can override these.
    'imports' => [
        // KB; PHP's upload_max_filesize / post_max_size still cap it.
        'max_upload_size' => env('KINETIX_IMPORT_MAX_UPLOAD_SIZE', 102400),

        'preview'      => env('KINETIX_IMPORT_PREVIEW', true),
        'preview_rows' => env('KINETIX_IMPORT_PREVIEW_ROWS', 10),

        // Columns shown before "show all columns" (0 = no cap).
        'preview_columns' => env('KINETIX_IMPORT_PREVIEW_COLUMNS', 8),

        // 'auto' goes full screen past `fullscreen_threshold` columns;
        // 'modal' | 'fullscreen' | 'sheet' pin one surface.
        'layout'               => env('KINETIX_IMPORT_LAYOUT', 'auto'),
        'fullscreen_threshold' => env('KINETIX_IMPORT_FULLSCREEN_THRESHOLD', 12),

        // Rows per read pass for xls/xlsx (bounds worker memory).
        'spreadsheet_chunk_size' => env('KINETIX_IMPORT_SPREADSHEET_CHUNK', 2000),

        // A savepoint per row, so a failed row leaves nothing behind.
        // false = one transaction per chunk.
        'transaction_per_row' => (bool) env('KINETIX_IMPORT_TRANSACTION_PER_ROW', true),
    ],

    // ── Published translations ───────────────────────────────── docs: locale, wording
    'translations' => [
        // Locales `--tag=kinetix-translations` publishes (and kinetix:upgrade
        // refreshes). null = all. Env: KINETIX_TRANSLATION_LOCALES=en,es
        'locales' => env('KINETIX_TRANSLATION_LOCALES'),

        // Flags forwarded to `vue-i18n:generate` on upgrade. An app that
        // compiles per-locale files must mirror its flags here.
        'vue_i18n_options' => [
            // '--multi-locales' => true,
        ],

        // What the app calls a team, and the staff who answer conversations.
        // null = as shipped | 'organization', 'company', 'business' or
        // 'workspace' | your word per locale. Publish the translations after.
        'terms' => [
            'team'  => null, // ['es' => ['one' => 'negocio', 'many' => 'negocios', 'gender' => 'm']]
            'staff' => null,
        ],
    ],

    // ── Date formats ──────────────────────────────────────────── docs: tables
    // Carbon isoFormat tokens for ->date() / ->dateTime() without a format.
    'formats' => [
        'date'     => env('KINETIX_DATE_FORMAT', 'll'),
        'datetime' => env('KINETIX_DATETIME_FORMAT', 'lll'),

        // Timezone dates are shown in: an IANA name, or [Class::class, 'method']
        // given the current team. Null = as they come (app.timezone). Display only.
        'display_timezone' => env('KINETIX_DISPLAY_TIMEZONE'),
    ],

    // ── Notifications ──────────────────────────────────── docs: notifications
    'notifications' => [
        // Persist through Laravel's database channel; false = session only.
        'database' => env('KINETIX_DATABASE_NOTIFICATIONS', false),

        // Broadcast system notifications in real time, for an app that set up
        // Echo itself instead of the `broadcasting.echo` block.
        'broadcast' => env('KINETIX_NOTIFICATIONS_BROADCAST', false),

        // Unread notifications loaded per page (database mode).
        'limit' => env('KINETIX_NOTIFICATIONS_LIMIT', 15),

        // Bell toasts on screen at once; the rest fold into one summary
        // toast. 0 turns bell toasts off.
        'max_toasts' => env('KINETIX_NOTIFICATIONS_MAX_TOASTS', 3),

        // Fallback poll (ms) when there is no Echo; 0 disables it.
        'poll' => env('KINETIX_NOTIFICATIONS_POLL', 30000),

        // Per team: the active team's notifications plus unstamped global ones.
        'teams' => env('KINETIX_NOTIFICATIONS_TEAMS'),

        // Plays only for notifications that arrive live, never on page load.
        'sound' => [
            'enabled' => env('KINETIX_NOTIFICATIONS_SOUND', true),
            'path'    => env('KINETIX_NOTIFICATIONS_SOUND_PATH', '/vendor/kinetix/notification.wav'),
        ],
    ],

    // ── Broadcasting ───────────────────────────────────── docs: notifications
    // Uncomment `echo` for real-time notifications; the broadcaster
    // ('reverb', 'pusher', 'ably', 'null') matches broadcasting.default.
    'broadcasting' => [

        // 'echo' => [
        //     'broadcaster' => 'reverb',
        //     'key' => env('VITE_REVERB_APP_KEY'),
        //     'wsHost' => env('VITE_REVERB_HOST', '127.0.0.1'),
        //     'wsPort' => env('VITE_REVERB_PORT', 8080),
        //     'wssPort' => env('VITE_REVERB_PORT', 443),
        //     'forceTLS' => env('VITE_REVERB_SCHEME', 'https') === 'https',
        //     'enabledTransports' => ['ws', 'wss'],
        // ],

    ],

    // ── Teams ──────────────────────────────────────────── docs: installation
    // Team-scoped routes and data. The default of every module's `teams` flag.
    'teams' => env('KINETIX_TEAMS_ENABLED', false),

    // ── Host-model key types ───────────────────────────── docs: installation
    // Column type for ids of YOUR models in Kinetix migrations. 'auto' reads
    // the model's primary key; pin 'bigint' | 'uuid' | 'ulid' | 'string' when
    // it can't. Morph targets can be any model, so 'morph' has no auto mode.
    'key_types' => [
        'user'  => env('KINETIX_USER_KEY_TYPE', 'auto'),
        'team'  => env('KINETIX_TEAM_KEY_TYPE', 'auto'),
        'morph' => env('KINETIX_MORPH_KEY_TYPE', 'bigint'),
    ],

    // ── Team switcher ──────────────────────────────────── docs: team-switcher
    // Shares the user's teams (each with a switch URL) as `kinetix_teams`.
    // Kinetix doesn't own your Team model: name your relations and routes.
    'team_switcher' => [
        'enabled' => env('KINETIX_TEAM_SWITCHER_ENABLED', false),

        'teams_relation'   => 'teams',
        'current_relation' => 'currentTeam',
        'name_attribute'   => 'name',

        // Receives the team's route key.
        'switch_route' => env('KINETIX_TEAM_SWITCH_ROUTE', 'teams.switch'),

        // Shows "New team" when set.
        'create_route' => env('KINETIX_TEAM_CREATE_ROUTE'),

        // Translation keys or plain strings.
        'labels' => [
            'switch' => 'kinetix.teams_switch',  // the menu's heading
            'select' => 'kinetix.teams_select',  // the trigger with no team
            'create' => 'kinetix.teams_new',     // the create item
        ],

        // Read by KinetixTeams::redirectAfterCreate(): a route name or a callback.
        'redirect_after_create' => null,

        // A logo per team: `attribute` is a URL or a path on `disk`; without
        // one, `default` (Lucide name or image), then the initials.
        'logo' => [
            'enabled'   => false,
            'attribute' => 'logo',
            'disk'      => null,
            'resolver'  => null,
            'default'   => null,
        ],

        // A dot in the color of the team's type (enum getColor() or `colors`);
        // `icon`/`icons`/`enum_icons` swap it for a Lucide icon.
        'indicator' => [
            'enabled'       => false,
            'attribute'     => null,
            'colors'        => [],
            'resolver'      => null,
            'icon'          => null,
            'icons'         => [],
            'enum_icons'    => false,
            'icon_resolver' => null,
        ],

        // Teams shared per page; past it, a search box. null = all.
        'max_teams' => 20,

        // Column the search matches; null = `name_attribute`.
        'search_column' => null,

        'search_throttle' => '60,1',
    ],

    // Someone signed in who belongs to no team: where `kinetix.team-required`
    // sends them, and what Kinetix's page offers. Docs: team-switcher.md#no-team.
    'no_team' => [
        // null = Kinetix's page; or a route name, a path, or [Class::class, 'method'] given ($user).
        'redirect' => env('KINETIX_NO_TEAM_REDIRECT'),
        'view'     => env('KINETIX_NO_TEAM_VIEW', 'Kinetix/NoTeam'),
        // Their pending invitations (verified email only) and "Create my team" (team_switcher.create_route).
        'invitations' => true,
        'create'      => true,
    ],

    // ── Routes ─────────────────────────────────────────── docs: installation
    // Prefix of every Kinetix endpoint; the published components call these
    // URLs themselves. `php artisan kinetix:routes` lists them.
    'route_prefix' => env('KINETIX_ROUTE_PREFIX', '_kinetix'),

    // ── Agent skills ───────────────────────────────────── docs: installation
    // Where `--tag=kinetix-skills` writes the skills coding agents read.
    'skills_path' => env('KINETIX_SKILLS_PATH', '.claude/skills'),

    // Whether kinetix:upgrade re-publishes them. null = leave them to Laravel
    // Boost when it covers them; true always, false never.
    'skills_publish_on_upgrade' => null,

    // ── Tailwind ───────────────────────────────────────── docs: installation
    // Adds `@source not` for the skills folders to resources/css/app.css, so
    // classes quoted in skill examples don't reach your CSS (Tailwind 4.1+).
    'tailwind' => [
        'exclude_agent_skills' => env('KINETIX_TAILWIND_EXCLUDE_AGENT_SKILLS', true),
    ],

    // ── Middleware ─────────────────────────────────────── docs: installation
    // The stack of every Kinetix route.
    'middleware' => ['web', 'auth'],

    // Extra middleware for one module's signed-in routes, keyed by its config
    // name: 'webhooks' => ['kinetix.entitled:webhooks.manage']. Core keys:
    // tables, forms, uploads, imports, exports, developers. Guest routes never
    // get these.
    // @var array<string, list<string>>
    'module_middleware' => [],

    // ── Shared props kept between visits ────────────────── docs: performance
    // With inertia-laravel 3 the props in `once` are sent once and kept until
    // the user, team, locale or module state changes, or `once_ttl` seconds
    // pass. [] sends every prop on every visit. After changing that state in
    // your code, call KinetixSharedProps::refresh().
    'shared_props' => [
        'once' => [
            'kinetix_tours',
            'kinetix_locale',
            'kinetix_cookie_consent',
            'kinetix_queue',
            'kinetix_health',
            'kinetix_reports_center',
            // Per-user state another user can change (shows after once_ttl):
            // 'kinetix_teams', 'kinetix_permissions', 'kinetix_features',
            // 'kinetix_onboarding', 'kinetix_accessibility',
        ],
        'once_ttl' => 3600,
    ],

    // ── Permissions (spatie/laravel-permission) ─────────── docs: permissions
    'permissions' => [
        'enabled' => env('KINETIX_PERMISSIONS_ENABLED', false),
        'teams'   => env('KINETIX_PERMISSIONS_TEAMS'),
        // Bypasses every gate check.
        'super_admin_role' => env('KINETIX_SUPER_ADMIN_ROLE', 'super-admin'),
        // Grants a team's owner the registered abilities (policies still run).
        'owner_bypass' => [
            // true ($user->ownsTeam($team)) | callback | null (off).
            'using' => env('KINETIX_PERMISSIONS_OWNER_BYPASS'),
            // null = every registered ability, or a list of patterns.
            'only' => null,
            // Patterns removed from the grant, e.g. ['users', 'settings'].
            'except' => [],
        ],
        'guard' => env('KINETIX_PERMISSIONS_GUARD', 'web'),

        // Abilities the Gate grants without a stored row: 'auto' (owner
        // bypass + Gate::define), 'sweep' (asks the Gate for every ability,
        // ~40 ms per full load on 280 keys), 'off' (stored rows only).
        'dynamic_grants' => env('KINETIX_PERMISSIONS_DYNAMIC_GRANTS', 'auto'),

        // Roles the UI refuses to create, edit or delete; null = super_admin_role.
        'protected_roles' => null,

        // fn (string $name, int|string|null $teamId): ?string, a label per role.
        'role_label' => null,

        // Where Resource subclasses are discovered; null = register by hand.
        'discover_path'      => app_path('Kinetix/Resources'),
        'discover_namespace' => 'App\\Kinetix\\Resources',
    ],

    // ── Password confirmation ───────────────────────────────── docs: sessions
    // One budget for every endpoint that checks the current password.
    'password_confirmation' => [
        'throttle' => '5,1',
    ],

    // ── Credentials ──────────────────────────────────────── docs: credentials
    // Password lifecycle and sign-in identity fields. Every rule is off until
    // you set it. Migrations: `--tag=kinetix-credentials-migrations`.
    'credentials' => [
        'enabled' => env('KINETIX_CREDENTIALS_ENABLED', false),

        // null falls back to `membership.user_model`, then App\Models\User.
        'user_model' => env('KINETIX_CREDENTIALS_USER_MODEL'),

        // More authenticatables (a client portal), each with its own model and
        // identity rules: KinetixIdentity::for('client')->attempt(...).
        //
        //   'profiles' => [
        //       'client' => [
        //           'user_model' => App\Models\Client::class,
        //           'identity'   => ['fields' => ['email', 'phone'], 'phone_country' => 'MX'],
        //       ],
        //   ],
        'profiles' => [],

        // What people sign in with: add 'username' / 'phone' for staff without
        // email (`--tag=kinetix-identity-migrations`, then KinetixIdentity::attempt()).
        'identity' => [
            'fields' => ['email'],

            // Country for a phone typed without a code ('MX'); '' keeps the digits.
            'phone_country' => env('KINETIX_IDENTITY_PHONE_COUNTRY', ''),

            // No `@`, so a username can never pass for someone's email.
            'username_pattern' => '/^[a-zA-Z0-9._-]{3,32}$/',
        ],

        'passwords' => [
            // Days a password stays valid; null = never expires. Passwords set
            // before the policy count as current.
            'expires_after_days' => env('KINETIX_PASSWORD_EXPIRES_DAYS'),

            // Previous passwords that may not be reused (0 = off, max 5).
            'history' => env('KINETIX_PASSWORD_HISTORY', 0),

            // Hours an unused temporary credential lasts; enforce it in your
            // login with KinetixPasswords::temporaryHasExpired($user).
            'temporary_ttl_hours' => env('KINETIX_PASSWORD_TEMPORARY_TTL', 48),

            // A TemporaryPasswordNotification subclass (another channel); null = mail.
            'notification' => null,

            // Days before expiry the UI starts warning (0 = never).
            'warn_before_days' => env('KINETIX_PASSWORD_WARN_DAYS', 7),

            // Routes (fnmatch) or paths `kinetix.password` lets through for a
            // user who must change it. Login, logout and the change screen always pass.
            'except' => [],

            'view'           => env('KINETIX_PASSWORD_VIEW', 'Kinetix/PasswordChange'),
            'redirect_after' => env('KINETIX_PASSWORD_REDIRECT', '/'),
        ],
    ],

    // ── Membership ────────────────────────────────────────── docs: membership
    // Admin-provisioned members: an admin adds a person and a role, the person
    // activates their account. Members never become owners or admins.
    'membership' => [
        'enabled'    => env('KINETIX_MEMBERSHIP_ENABLED', false),
        'teams'      => env('KINETIX_MEMBERSHIP_TEAMS'),
        'user_model' => env('KINETIX_MEMBERSHIP_USER_MODEL', 'App\\Models\\User'),
        // Roles a member can be given. null follows the Roles screen; or an
        // array, or an invokable receiving the team key. The super-admin is
        // never assignable here.
        'assignable_roles'  => null,
        'activation_expiry' => env('KINETIX_MEMBERSHIP_ACTIVATION_HOURS', 72),

        // 'activation': no User until the person sets a password. 'direct':
        // created now with a temporary password (needs `credentials.enabled`).
        'provisioning' => env('KINETIX_MEMBERSHIP_PROVISIONING', 'activation'),

        // 'mail' | 'sms' | 'manual' (the link is shown to the admin once).
        'delivery' => env('KINETIX_MEMBERSHIP_DELIVERY', 'mail'),

        // Someone who already has an account: 'invite' (signs in to accept),
        // 'attach' (added at once, told so) or 'reject' (422).
        'existing_users' => env('KINETIX_MEMBERSHIP_EXISTING_USERS', 'invite'),

        // The notification channel you registered for SMS (Vonage, Twilio…).
        'sms_channel' => env('KINETIX_MEMBERSHIP_SMS_CHANNEL', 'vonage'),

        // A subclass adding your channel's method (toVonage()…); required for SMS.
        'activation_notification' => null,

        // 'email' | 'username' | 'phone'; one of `credentials.identity.fields`.
        'identifier'      => env('KINETIX_MEMBERSHIP_IDENTIFIER', 'email'),
        'activation_view' => env('KINETIX_MEMBERSHIP_ACTIVATION_VIEW', 'Kinetix/MemberActivation'),
        // After activation: a path, a route name (team filled from the
        // invitation) or [Class::class, 'method'] given ($user, $provision).
        'redirect_after' => env('KINETIX_MEMBERSHIP_REDIRECT', '/'),

        // Callbacks that (de)attach the user to your team pivot, given
        // ($user, MemberProvision). Required with teams on.
        // e.g. [\App\Kinetix\SyncProvisionedMember::class, 'attach']
        'attach_member' => null,
        'detach_member' => null,

        // On revoke, a member whose current team was this one moves to another
        // of their teams, or to none. false = your detach_member handles it.
        'reset_current_team' => true,

        // Roles from your own logic: a callback given ($user, ?string $to,
        // ?string $from, MemberProvision). null = a Roles-screen role.
        'assign_role' => null,

        // A MemberFields subclass for extra member data
        // (`kinetix-membership-migrations`).
        'fields' => null,

        // Members holding these can't have their password reset by someone
        // who doesn't hold them too.
        'protected_permissions' => ['roles.manage'],

        'resend_throttle' => '6,1',
        'invite_throttle' => '10,1',
    ],

    // ── Settings ────────────────────────────────────────────── docs: settings
    // Class-based settings pages stored in `kinetix_settings`.
    'settings' => [
        'enabled'   => env('KINETIX_SETTINGS_ENABLED', false),
        'teams'     => env('KINETIX_SETTINGS_TEAMS'),
        'cache'     => env('KINETIX_SETTINGS_CACHE', true),
        'cache_key' => 'kinetix.settings',
        'view'      => env('KINETIX_SETTINGS_VIEW', 'Kinetix/Settings'),

        // @var array<int, class-string<\Happones\Kinetix\Settings\SettingsPage>>
        'pages' => [],
    ],

    // ── Webhooks ────────────────────────────────────────────── docs: webhooks
    // Customers subscribe endpoints to your events; deliveries are signed,
    // queued, retried, logged and checked against SSRF.
    'webhooks' => [
        'enabled' => env('KINETIX_WEBHOOKS_ENABLED', false),

        // 'auto' uses spatie/laravel-webhook-server when installed (its own
        // signature header and retries), else 'native'.
        'driver' => env('KINETIX_WEBHOOKS_DRIVER', 'auto'),

        'teams' => env('KINETIX_WEBHOOKS_TEAMS'),

        // Private/loopback URLs: development only.
        'allow_private' => env('KINETIX_WEBHOOKS_ALLOW_PRIVATE', false),

        // With teams on and no team resolved: 'skip' delivers nothing (and
        // logs); 'platform' delivers to the team-less endpoints.
        'unresolved_team' => 'skip',

        'timeout' => env('KINETIX_WEBHOOKS_TIMEOUT', 10),
        'tries'   => env('KINETIX_WEBHOOKS_TRIES', 3),

        // Delivery log: store payloads (off for sensitive events), cap the
        // stored response; prune with kinetix:webhooks:prune.
        'log_payloads'   => env('KINETIX_WEBHOOKS_LOG_PAYLOADS', true),
        'response_limit' => env('KINETIX_WEBHOOKS_RESPONSE_LIMIT', 1000),
        'retention_days' => env('KINETIX_WEBHOOKS_RETENTION_DAYS', 30),

        // Redirects a native delivery follows (0 = none); each hop is re-checked.
        'follow_redirects' => 0,

        // "Send test" and "redeliver" (one counter).
        'test_throttle' => '6,1',

        // Names the headers: X-Kinetix-Event, -Signature, -Delivery, -Test.
        // Receivers read them by name: tell your customers before changing it.
        'header_prefix' => env('KINETIX_WEBHOOKS_HEADER_PREFIX', 'X-Kinetix'),

        // What "send test" sends: {"event": ..., "data": ...}. payload: an
        // array, a callback given (endpoint, event), or null for a message
        // with the app's name.
        'test' => [
            'event'   => 'webhook.test',
            'payload' => null,
        ],

        // The service the webhooks screen recommends to try webhooks with: a
        // URL of yours, or null to recommend none.
        'catcher_url' => env('KINETIX_WEBHOOKS_CATCHER_URL', 'https://webhookcatcher.com'),
    ],

    // ── Channels (WhatsApp / Telegram lines) ────────────────── docs: channels
    // Lines a team links: WhatsApp through Evolution API, Telegram bots.
    // Migrations: `kinetix-channels-migrations`.
    'channels' => [
        'enabled' => env('KINETIX_CHANNELS_ENABLED', false),

        'teams' => env('KINETIX_CHANNELS_TEAMS'),

        // Lines per team: a number, a callback given the team key, or null.
        'limit' => null,

        // Callback given (lines query, user) to narrow the lines a user sees.
        'visible' => null,

        // Public base URL providers call (a tunnel in development); null = app.url.
        'webhook_url' => env('KINETIX_CHANNELS_WEBHOOK_URL'),
        // Extra middleware on the inbound webhook routes.
        'webhook_middleware' => [],

        // Log of the calls providers make: event, result, duration and counts.
        // `log_payload` also keeps the content: your customers' messages.
        'webhook_log' => [
            'enabled'        => env('KINETIX_CHANNELS_WEBHOOK_LOG', false),
            'log_payload'    => env('KINETIX_CHANNELS_WEBHOOK_LOG_PAYLOAD', false),
            'body_limit'     => 10240, // bytes
            'retention_days' => env('KINETIX_CHANNELS_WEBHOOK_LOG_RETENTION_DAYS', 14),
        ],

        // Seconds between provider status checks while the linker polls.
        'check_interval' => 5,

        // Country preselected for a pairing-code number; null = browser region.
        'phone_country' => env('KINETIX_CHANNELS_PHONE_COUNTRY'),

        // Countries a WhatsApp number may come from (['MX']); null = any.
        // +1 is shared: 'US' also admits Canada and the Caribbean.
        'phone_countries' => null,

        // Status and QR changes on `kinetix.channels.{team}` (needs Echo).
        'broadcast' => env('KINETIX_CHANNELS_BROADCAST', false),

        // Link codes and test messages (one counter).
        'action_throttle' => '10,1',

        'providers' => [
            'whatsapp' => [
                'enabled' => env('KINETIX_CHANNELS_WHATSAPP', true),
                'driver'  => WhatsAppDriver::class,
                // The Evolution API server; null = evolution.base_url / api_key.
                'base_url'    => env('KINETIX_CHANNELS_EVOLUTION_URL'),
                'api_key'     => env('KINETIX_CHANNELS_EVOLUTION_KEY'),
                'integration' => 'WHATSAPP-BAILEYS',
                // Prefix of the instance names Kinetix creates on the server.
                'instance_prefix' => 'kinetix_',
                'qr_ttl'          => 30, // seconds a QR shows before it refreshes

                // One-to-one chats only (no groups, lists or newsletters).
                'direct_only' => env('KINETIX_CHANNELS_WHATSAPP_DIRECT_ONLY', false),

                // "typing…" before each message: min_ms + ms_per_char × length.
                'typing' => [
                    'enabled'     => env('KINETIX_CHANNELS_WHATSAPP_TYPING', false),
                    'min_ms'      => 800,
                    'ms_per_char' => 40,
                    'max_ms'      => 6000,
                ],

                // Extra webhook events to subscribe ('MESSAGES_DELETE').
                'webhook_events' => [],

                // A bot the Evolution server runs on every new line: a
                // definition array or a callback returning a WhatsAppBot.
                'bot' => null,
            ],
            'telegram' => [
                'enabled' => env('KINETIX_CHANNELS_TELEGRAM', true),
                'driver'  => TelegramDriver::class,
                // api.telegram.org, or your self-hosted Bot API server.
                'api_url' => env('KINETIX_CHANNELS_TELEGRAM_API', 'https://api.telegram.org'),
                'timeout' => 10,
            ],
        ],
    ],

    // ── Inbox ──────────────────────────────────────────────────── docs: inbox
    // Conversations on the lines, answered from <KinetixInbox>.
    // Migrations: `kinetix-inbox-migrations`.
    'inbox' => [
        'enabled' => env('KINETIX_INBOX_ENABLED', false),

        // Message files; null = filesystem.private_disk. Keep it private.
        'disk'      => env('KINETIX_INBOX_DISK'),
        'directory' => 'kinetix/inbox',

        // Attachments: size cap (KB) and MIME types ([] = any).
        'max_upload_kb'  => 16384,
        'accepted_mimes' => [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif',
            'video/mp4', 'video/quicktime', 'audio/mpeg', 'audio/ogg', 'audio/mp4', 'audio/wav',
            'application/pdf', 'text/plain', 'text/csv',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
        ],

        // The team's members: a callback given the team key, or the team
        // model's `members_relation`.
        'members'          => null,
        'members_relation' => 'members',
        'name_attribute'   => 'name',

        // Callback given the Conversation, returning your contact model.
        'contact_resolver' => null,

        // Callback given (conversation, author) returning your own
        // {{placeholders}}: ['negocio' => 'Acme'].
        'variables' => null,

        // Show messages sent outside the inbox (from the phone, by a bot).
        'mirror_sent' => true,

        // Seconds between refreshes without broadcasting.
        'poll' => ['list' => 15, 'thread' => 5],

        // Conversations per page, and messages per thread page.
        'page_size'          => 25,
        'messages_page_size' => 40,
    ],

    // ── Flows (inbox bots) ───────────────────────────────────────── docs: flows
    // Needs Channels and the Inbox. Migrations: `kinetix-flows-migrations`;
    // schedule `kinetix:flows:resume` every minute.
    'flows' => [
        'enabled' => env('KINETIX_FLOWS_ENABLED', false),

        // Step back when a person answers; don't start where one is assigned.
        'pause_on_reply' => true,
        'skip_assigned'  => true,

        // Nodes per run (a loop guard).
        'max_steps' => 50,

        // HTTP nodes: timeout (s); the simulator calls for real (SSRF-checked).
        'http_timeout'  => 10,
        'simulate_http' => true,

        // Redirects an HTTP node follows (0 = none); each hop is re-checked.
        'follow_redirects' => 0,

        'simulate_throttle' => '10,1',
    ],

    // ── API request logs ────────────────────────────────── docs: integration-logs
    // Add `kinetix.api-log` to your API group; schedule kinetix:api-logs:prune.
    // With teams on, a row belongs to the caller's team.
    'api_logs' => [
        'enabled' => env('KINETIX_API_LOGS_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        'teams' => env('KINETIX_API_LOGS_TEAMS'),

        // The client's User-Agent (an SDK, a CLI and its version).
        'log_user_agent' => env('KINETIX_API_LOGS_USER_AGENT', true),
        // The id each request gets, stored and sent back in this header; an id
        // the app or a proxy already set is kept. null = none.
        'request_id_header' => env('KINETIX_API_LOGS_REQUEST_ID_HEADER', 'X-Request-Id'),
        // Request headers to keep. One that looks like a secret is redacted.
        'log_headers' => ['accept', 'content-type', 'origin'],
        // The query string: it can hold personal data.
        'log_query'         => env('KINETIX_API_LOGS_QUERY', false),
        'log_request_body'  => env('KINETIX_API_LOGS_REQUEST_BODY', false),
        'log_response_body' => env('KINETIX_API_LOGS_RESPONSE_BODY', false),
        'body_limit'        => env('KINETIX_API_LOGS_BODY_LIMIT', 10240),
        'retention_days'    => env('KINETIX_API_LOGS_RETENTION_DAYS', 30),
        // Keys redacted on top of the built-in rule (substring, any case).
        'redact' => ['password', 'password_confirmation', 'secret', 'token', 'authorization'],
    ],

    // ── PDF templates ──────────────────────────────────────── docs: pdf-templates
    // driver: auto | spatie | barryvdh | dompdf ('auto' = first installed).
    'pdf' => [
        'enabled' => env('KINETIX_PDF_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        'driver' => env('KINETIX_PDF_DRIVER', 'auto'),
        'teams'  => env('KINETIX_PDF_TEAMS'),
    ],

    // ── Search ──────────────────────────────────────────────────── docs: search
    // Guardrails of every type-ahead endpoint (selects, pickers, tags, help).
    'search' => [
        // Longer terms are truncated (null = uncapped).
        'max_length' => env('KINETIX_SEARCH_MAX_LENGTH', 100),
        // Shortest term that queries selects, filters and relation pickers.
        'min_chars'         => env('KINETIX_SEARCH_MIN_CHARS', 1),
        'throttle'          => env('KINETIX_SEARCH_THROTTLE', '120,1'),
        'relation_throttle' => env('KINETIX_RELATION_PICKER_THROTTLE', '60,1'),
        // Lookups one user has in flight (null = off; needs cache locks).
        'concurrency' => env('KINETIX_SEARCH_CONCURRENCY'),
        // Frees a slot a crashed worker never released; keep it ≥ the timeout.
        'concurrency_ttl' => 15,
        // Statement budget (ms) for select and picker queries (null = off).
        'timeout' => env('KINETIX_SEARCH_TIMEOUT_MS'),
        // Language for SearchMode::FullText on PostgreSQL (MySQL and MariaDB
        // use the index's own parser).
        'full_text' => ['language' => env('KINETIX_SEARCH_FULL_TEXT_LANGUAGE', 'english')],
        // Teams on: relationship selects, filters and pickers only list the
        // active team's rows (ScopedToTeam models, tables with `team_column`).
        'team_scope'  => env('KINETIX_SEARCH_TEAM_SCOPE', true),
        'team_column' => 'team_id',
        // Seconds the cache remembers whether a table has `team_column`.
        'schema_cache_ttl' => 3600,
        // Browser: typing debounce (ms), answer cache (seconds, entries).
        'client' => [
            'debounce'      => 250,
            'cache_ttl'     => 30,
            'cache_entries' => 100,
        ],
    ],

    // ── Spotlight (Cmd+K) ─────────────────────────────────────── docs: spotlight
    'spotlight' => [
        'enabled' => env('KINETIX_SPOTLIGHT_ENABLED', false),
        // 'auto' uses Scout for Searchable models, else 'database' (LIKE).
        'driver' => env('KINETIX_SPOTLIGHT_DRIVER', 'auto'),

        // Results per source (->limit() overrides).
        'limit' => env('KINETIX_SPOTLIGHT_LIMIT', 5),

        // Shortest query that fans out to the sources.
        'min_chars' => env('KINETIX_SPOTLIGHT_MIN_CHARS', 2),

        'throttle' => env('KINETIX_SPOTLIGHT_THROTTLE', '60,1'),

        // Where SpotlightSource classes are discovered; null = off.
        'discover_path'      => app_path('Kinetix/Spotlight'),
        'discover_namespace' => 'App\\Kinetix\\Spotlight',
    ],

    // ── Developer tokens (laravel/sanctum) ───────────────────── docs: tokens
    'tokens' => [
        'enabled' => env('KINETIX_TOKENS_ENABLED', false),

        // @var array<string, string> ability key => label; [] = full access ('*')
        'scopes' => [],

        // @var array<int, string> abilities the create form starts with ticked
        'default_scopes' => [],

        // Column on personal_access_tokens naming the token's team: lists,
        // stamps and revokes per team. null = one list for every team.
        'team_column' => env('KINETIX_TOKENS_TEAM_COLUMN'),

        // Seal through an ability instead ('team:' stores `team:{teamKey}`).
        'team_ability' => null,

        // @var array<int, string> abilities added to every new token, hidden
        'stamp_abilities' => [],

        // @var array<int, string> middleware for the create route only
        'create_middleware' => [],

        // `kinetix.token-team` rejects (403) a token without a team.
        'require_team' => false,
    ],

    // ── Accessibility ────────────────────────────────────── docs: accessibility
    // Per-user preferences, applied to the document root.
    'accessibility' => [
        'enabled' => env('KINETIX_ACCESSIBILITY_ENABLED', false),

        // Until a user picks their own.
        'defaults' => [
            'reducedMotion'  => false,
            'highContrast'   => false,
            'textSize'       => 'normal', // normal | large | x-large
            'underlineLinks' => false,
            'enhancedFocus'  => false,
        ],
    ],

    // ── Motion ───────────────────────────────────────────── docs: accessibility
    // 'reduced' stills alerts, banners and carousels for everyone; the OS
    // setting and each user's preference apply either way.
    'motion' => env('KINETIX_MOTION', 'full'), // full | reduced

    // ── Lightbox ─────────────────────────────────────────────── docs: lightbox
    'lightbox' => [
        // Open Markdown images (help, docs) in the lightbox; a component's
        // `lightbox` prop wins.
        'markdown' => (bool) env('KINETIX_LIGHTBOX_MARKDOWN', true),
    ],

    // ── Dismissals ─────────────────────────────────────────────── docs: alerts
    // Remembers permanently closed alerts per user, on every device.
    // Migration: `--tag=kinetix-dismissals-migrations`.
    'dismissals' => [
        'enabled' => env('KINETIX_DISMISSALS_ENABLED', false),
    ],

    // ── GDPR self-service ────────────────────────────────────────── docs: gdpr
    // Data export and account deletion; register sections with KinetixGdpr::export().
    'gdpr' => [
        'enabled' => env('KINETIX_GDPR_ENABLED', false),

        // 'anonymize' scrubs the columns below; 'delete' removes the record.
        'deletion' => env('KINETIX_GDPR_DELETION', 'anonymize'),

        // Ask for the current password before exporting or deleting.
        'require_password' => env('KINETIX_GDPR_REQUIRE_PASSWORD', true),

        // @var array<string, mixed> column => replacement value on anonymize
        'anonymize' => [
            // 'name'  => 'Deleted user',
            // 'email' => null,
        ],

        // Where the SPA goes after the account is deleted.
        'redirect' => env('KINETIX_GDPR_REDIRECT', '/'),

        'export_throttle' => '3,60',
    ],

    // ── Onboarding checklist ───────────────────────────────── docs: onboarding
    'onboarding' => [
        'enabled' => env('KINETIX_ONBOARDING_ENABLED', false),

        // Send the checklist with every response (no fetch on mount). Your
        // `completedUsing` callbacks then run on every request: keep them cheap.
        'share' => env('KINETIX_ONBOARDING_SHARE', true),

        // Progress per team instead of per user.
        'teams' => env('KINETIX_ONBOARDING_TEAMS'),
    ],

    // ── Product tours (driver.js) ─────────────────────────────────── docs: tours
    'tours' => [
        'enabled' => env('KINETIX_TOURS_ENABLED', false),

        // Where "seen" lives: 'local' (browser) or 'database' (per user,
        // `kinetix-tours-migrations`).
        'driver' => env('KINETIX_TOURS_DRIVER', 'local'),

        // No auto-start under automation (Playwright, Selenium), whose clicks
        // the overlay would swallow; `?kinetix-tours=1` turns them back on.
        'skip_when_automated' => (bool) env('KINETIX_TOURS_SKIP_WHEN_AUTOMATED', true),
    ],

    // ── Connected accounts (laravel/socialite) ─────────── docs: connected-accounts
    'connected_accounts' => [
        'enabled' => env('KINETIX_CONNECTED_ACCOUNTS_ENABLED', false),

        // Sign in / register with a provider.
        'login_enabled' => env('KINETIX_CONNECTED_ACCOUNTS_LOGIN', false),

        // Never unlink the last provider of a user without a password.
        'prevent_lockout' => true,

        // After linking the user goes back to the page they started from; this
        // is the fallback: a path/URL or [Class::class, 'method'] (user, provider).
        'redirect'               => env('KINETIX_CONNECTED_ACCOUNTS_REDIRECT', '/'),
        'login_redirect'         => env('KINETIX_CONNECTED_ACCOUNTS_LOGIN_REDIRECT', '/'),
        'login_failure_redirect' => env('KINETIX_CONNECTED_ACCOUNTS_LOGIN_FAILURE', '/login'),

        // A provider login with the email of an existing, unlinked user:
        // 'verified' links only a verified email; 'never' asks them to sign in
        // first; 'always' links on the email alone (unsafe unless every
        // provider verifies emails).
        'link_by_email' => env('KINETIX_CONNECTED_ACCOUNTS_LINK_BY_EMAIL', 'verified'),

        // Providers that only return verified emails.
        'verified_email_providers' => ['github', 'bitbucket'],

        // Callback given ($socialiteUser, string $provider) returning bool.
        'email_verified' => null,

        // Callback given ($user, Request, bool $remember) returning a challenge
        // Response or null; null uses Fortify's two-factor challenge.
        'two_factor_challenge' => null,

        // key => [label, icon, color]; icon is a built-in glyph (github|google).
        'providers' => [
            // 'github' => ['label' => 'GitHub', 'icon' => 'github', 'color' => '#181717'],
            // 'google' => ['label' => 'Google', 'icon' => 'google', 'color' => '#4285F4'],
        ],
    ],

    // ── Comments ─────────────────────────────────────────────── docs: comments
    'comments' => [
        'enabled' => env('KINETIX_COMMENTS_ENABLED', false),

        // Name the record with a signed reference instead of type + id.
        // null = required with teams on; false then needs a model policy.
        'require_reference' => null,
    ],

    // ── Tags ───────────────────────────────────────────────────── docs: tags
    'tags' => [
        'enabled' => env('KINETIX_TAGS_ENABLED', false),

        // Same as comments.require_reference.
        'require_reference' => null,
    ],

    // ── Announcements ("What's new") ─────────────────────── docs: announcements
    'announcements' => [
        'enabled' => env('KINETIX_ANNOUNCEMENTS_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        // Entries per feed request without `?limit=` (max 50).
        'feed_limit' => env('KINETIX_ANNOUNCEMENTS_FEED_LIMIT', 20),

        // Entries the banner rotates without its own `limit` (max 10).
        'banner_limit' => env('KINETIX_ANNOUNCEMENTS_BANNER_LIMIT', 3),

        // Markdown bodies rendered to safe HTML; off = plain text.
        'markdown' => env('KINETIX_ANNOUNCEMENTS_MARKDOWN', true),

        // Levels with their status color and icon. Label your own in
        // `kinetix.announcements_level_{slug}`.
        'levels' => [
            'info'    => ['color' => 'gray', 'icon' => 'info'],
            'feature' => ['color' => 'success', 'icon' => 'sparkles'],
            'fix'     => ['color' => 'info', 'icon' => 'wrench'],
        ],

        // Send the unread count and banner with every response (no fetch on mount).
        'share' => env('KINETIX_ANNOUNCEMENTS_SHARE', true),

        // An announcement belongs to its team; a NULL team is platform-wide.
        'teams' => env('KINETIX_ANNOUNCEMENTS_TEAMS'),
    ],

    // ── Markdown content ─────────────────────────────────────── docs: markdown
    // Code highlighting with phiki/phiki when installed; two themes (the dark
    // one under `.dark`). cache_store null = no cache.
    'markdown' => [
        'highlight' => [
            'enabled'     => env('KINETIX_MARKDOWN_HIGHLIGHT', true),
            'themes'      => ['light' => 'github-light', 'dark' => 'github-dark'],
            'cache_store' => env('KINETIX_MARKDOWN_HIGHLIGHT_CACHE'),
        ],
    ],

    // ── Docs ──────────────────────────────────────────────────────── docs: docs
    // Pages from `{path}/{locale}/{section}/{page}.md`, rendered into `view`
    // (`php artisan kinetix:make-docs-page`).
    'docs' => [
        'enabled' => env('KINETIX_DOCS_ENABLED', false),

        // null = resource_path('docs').
        'path' => env('KINETIX_DOCS_PATH'),

        // Section order; null = by each index.md `order`, then name.
        'sections' => null,

        // null = the locale directories.
        'locales' => null,

        // null = config('app.fallback_locale').
        'fallback_locale' => env('KINETIX_DOCS_FALLBACK_LOCALE'),

        'routes' => [
            'enabled' => true,
            'prefix'  => 'docs',
            'name'    => 'docs.',
            // ['web'] = public. Add 'auth' (or your own) to make them private.
            'middleware' => ['web'],
            'domain'     => null,
        ],

        'view' => 'Kinetix/Docs',

        // Callback given the request, returning extra `{{ name }}` values.
        'placeholders' => null,

        // API reference sections, from a file (['api' => 'openapi.json']) or
        // from Scramble, which publishes only the paths you list
        // (['api' => ['scramble' => 'default', 'include' => ['v1/*']]]).
        'openapi' => [],

        'reference' => [
            // Request examples, in this order: curl, php, javascript, python,
            // or a class of yours (Docs\OpenApi\Samples\RequestSample).
            'samples' => ['curl', 'php', 'javascript'],

            // What readers can download: a Postman collection, the OpenAPI
            // document. An empty list turns the button and its URLs off.
            'downloads' => ['postman', 'openapi'],

            // Callback given the collection (an array) and its section,
            // returning the one to send: add scripts, variables, folders…
            'postman' => null,

            // "Try it" on every endpoint: readers send real requests to your
            // API, from their browser, with their own token.
            'console' => false,

            // The page of yours with <KinetixDevelopers>, linked from an
            // answer: a route name, or a callback returning the URL.
            'developers' => null,

            // Scramble's document is written again when one of these files
            // or folders changes (paths from the project root).
            'watch' => ['app', 'routes', 'database/migrations', 'composer.lock'],
        ],

        // "Edit this page"; `{path}` is the file inside `path`.
        'edit_url' => null,

        // Keyed by path and modification time. null store = default.
        'cache' => [
            'enabled' => env('KINETIX_DOCS_CACHE', true),
            'store'   => env('KINETIX_DOCS_CACHE_STORE'),
        ],
    ],

    // ── Help center ────────────────────────────────────────── docs: help-center
    // Markdown articles, hidden from users the Gate denies. Screenshots:
    // `php artisan kinetix:help-screenshots` (Playwright in your app).
    'help' => [
        'enabled' => env('KINETIX_HELP_ENABLED', false),

        'path' => env('KINETIX_HELP_PATH'),

        // Your article route, used by Spotlight links.
        'show_route' => 'help.show',

        // Locales served (`{slug}.{locale}.md`); null = inferred.
        'locales' => null,

        // Language of the base `{slug}.md`; null = config('app.fallback_locale').
        'fallback_locale' => env('KINETIX_HELP_FALLBACK_LOCALE'),

        // Hide articles missing in the active locale instead of falling back.
        'hide_untranslated' => env('KINETIX_HELP_HIDE_UNTRANSLATED', false),

        // Caches the article index, never the rendered HTML.
        'cache' => [
            'enabled' => env('KINETIX_HELP_CACHE', false),
            'ttl'     => env('KINETIX_HELP_CACHE_TTL', 3600),

            // 'fingerprint' re-reads file mtimes (authoring); 'ttl' expires on
            // the TTL only (production).
            'strategy' => env('KINETIX_HELP_CACHE_STRATEGY', 'fingerprint'),
        ],

        'screenshots' => [
            // null = filesystem.disk.
            'disk' => env('KINETIX_HELP_SCREENSHOT_DISK'),

            'path_prefix' => 'help/screenshots',

            // Seconds a browser reuses a capture (always `private`); 0 = no cache.
            'cache_ttl' => env('KINETIX_HELP_SCREENSHOT_CACHE_TTL', 86400),

            // name => path (or ['path' => ..., 'full_page' => bool, 'delay' => ms]).
            'pages' => [
                // 'dashboard' => '/dashboard',
            ],

            'base_url' => env('KINETIX_HELP_SCREENSHOT_BASE_URL'),
            'viewport' => ['width' => 1440, 'height' => 900],

            // Settle delay after load (ms).
            'delay' => 700,

            // A dedicated account without two-factor.
            'credentials' => [
                'email'    => env('KINETIX_SCREENSHOT_EMAIL', ''),
                'password' => env('KINETIX_SCREENSHOT_PASSWORD', ''),
            ],

            // Your login form.
            'selectors' => [
                'email'         => '#email',
                'password'      => '#password',
                'submit'        => 'button[type=submit]',
                'logged_in_url' => '**/dashboard',
            ],

            'node_binary' => env('KINETIX_HELP_NODE_BINARY', 'node'),
        ],
    ],

    // ── Tables ──────────────────────────────────────────────────── docs: tables
    'tables' => [
        // Locale of numeric summaries ('de-DE'); null = app locale.
        'number_locale' => env('KINETIX_TABLES_NUMBER_LOCALE'),

        // Where an edit modal reads the record: 'server' (fresh copy) or 'row'
        // (the loaded row, no round-trip).
        'record_source' => env('KINETIX_TABLES_RECORD_SOURCE', 'server'),

        // Minutes a signed endpoint descriptor (every token a page hands the
        // browser) stays valid. null = no expiry, not recommended.
        'token_ttl' => env('KINETIX_TABLES_TOKEN_TTL', 1440),

        // Highest `perPage` a request may ask for.
        'max_per_page' => env('KINETIX_TABLES_MAX_PER_PAGE', 200),

        // Most ids one reorder request may carry (0 = no cap).
        'reorder_max' => env('KINETIX_TABLES_REORDER_MAX', 1000),

        // A row click opens its `view` (else `edit`) action; false = inert rows.
        'clickable_rows' => env('KINETIX_TABLES_CLICKABLE_ROWS', true),

        // Statement budget (ms) for count, page and aggregate queries
        // (MySQL, MariaDB, PostgreSQL); null = off.
        'query_timeout' => env('KINETIX_TABLES_QUERY_TIMEOUT_MS'),

        // For tables that call ->cachedTotal().
        'cached_total' => [
            // Seconds a total is kept.
            'ttl' => env('KINETIX_TABLES_CACHED_TOTAL_TTL', 60),

            // Smaller totals are always counted fresh.
            'minimum' => env('KINETIX_TABLES_CACHED_TOTAL_MINIMUM', 10000),

            // null = the default store.
            'store' => env('KINETIX_TABLES_CACHED_TOTAL_STORE'),
        ],
    ],

    // ── Saved views ──────────────────────────────────────────── docs: saved-views
    // Per-user table presets; a Table opts in with ->saveViews().
    'saved_views' => [
        'enabled' => env('KINETIX_SAVED_VIEWS_ENABLED', false),
    ],

    // ── Notification preferences ─────────────────── docs: notification-preferences
    // Per-user matrix of types × channels; only opt-outs are stored.
    'notification_preferences' => [
        'enabled' => env('KINETIX_NOTIFICATION_PREFERENCES_ENABLED', false),

        // key => label.
        'channels' => [
            'mail'      => 'Email',
            'database'  => 'In-app',
            'broadcast' => 'Push',
        ],

        // key => label, or register them at runtime.
        'types' => [
            // 'orders'    => 'Order updates',
            // 'marketing' => 'Marketing & tips',
        ],
    ],

    // ── Notification routing ─────────────────────────── docs: notification-routing
    // Each team picks who gets a type and on which channels.
    // Migrations: `kinetix-notification-routing-migrations`.
    'notification_routing' => [
        'enabled' => env('KINETIX_NOTIFICATION_ROUTING_ENABLED', false),

        'teams' => env('KINETIX_NOTIFICATION_ROUTING_TEAMS'),

        // null = the default queue.
        'queue' => env('KINETIX_NOTIFICATION_ROUTING_QUEUE'),

        // People per delivery job.
        'chunk' => 100,

        // Most people one notification reaches (the rest are logged).
        'max_recipients' => 500,

        // Callback given the team key, or the team model's `members_relation`.
        'members'          => null,
        'members_relation' => 'members',
        'name_attribute'   => 'name',

        'preview_throttle' => '30,1',
    ],

    // ── Forms ───────────────────────────────────────────────────── docs: forms
    'forms' => [
        // RichEditor driver: 'basic' | 'tiptap' (needs @tiptap/core and
        // @tiptap/starter-kit) | 'markdown'. Per field: ->editor().
        'rich_editor' => env('KINETIX_RICH_EDITOR', 'basic'),

        // Options a non-searchable relationship() field loads; past it the list
        // is cut and a warning logged (make the field searchable()).
        'relationship_options_limit' => env('KINETIX_RELATIONSHIP_OPTIONS_LIMIT', 200),

        // live() field recomputes.
        'recompute_throttle' => env('KINETIX_FORMS_RECOMPUTE_THROTTLE', '120,1'),

        // The icon ->help() puts beside a label. Icon: a name from the icon
        // registry. Side: top | right | bottom | left. Width: sm | md | lg.
        // Hover: the mouse opens it too; a click, a tap or Enter always does.
        'help' => [
            'icon'  => 'help-circle',
            'side'  => 'top',
            'width' => 'md',
            'hover' => true,
        ],

        // Keep the open tab and wizard step in the URL (?tab=, ?step=); never
        // inside modals. Per group: ->persistInQueryString(false).
        'query_string' => [
            'tabs'  => (bool) env('KINETIX_TABS_IN_QUERY_STRING', true),
            'steps' => (bool) env('KINETIX_WIZARD_STEPS_IN_QUERY_STRING', true),
        ],
    ],

    // ── Locations (AddressPicker) ───────────────────────────────── docs: forms
    // Where ->locations() reads countries, states and cities: the tables of
    // nnjeim/world or altwaireb/laravel-countries, your own tables, or a
    // LocationProvider class as `driver`. A column mapping you set replaces ours whole.
    'locations' => [
        'default' => env('KINETIX_LOCATIONS', 'world'),

        // Seconds lists and labels stay cached (0 = no cache).
        'cache_ttl' => (int) env('KINETIX_LOCATIONS_CACHE_TTL', 86400),

        // Seconds the browser may reuse an answer.
        'browser_cache' => (int) env('KINETIX_LOCATIONS_BROWSER_CACHE', 3600),

        // States listed whole up to this many (then searched); cities and
        // neighborhoods come this many at a time.
        'states_limit' => (int) env('KINETIX_LOCATIONS_STATES_LIMIT', 1000),
        'cities_limit' => (int) env('KINETIX_LOCATIONS_CITIES_LIMIT', 100),

        'neighborhoods_limit' => (int) env('KINETIX_LOCATIONS_NEIGHBORHOODS_LIMIT', 200),

        'providers' => [
            // nnjeim/world (rename the tables if you changed world.migrations.*.table_name).
            'world' => [
                'driver'     => 'database',
                'connection' => null,
                'countries'  => ['table' => 'countries', 'key' => 'id', 'code' => 'iso2', 'name' => 'name', 'active' => 'status'],
                'states'     => ['table' => 'states', 'key' => 'id', 'name' => 'name', 'country' => 'country_id'],
                'cities'     => ['table' => 'cities', 'key' => 'id', 'name' => 'name', 'country' => 'country_id', 'state' => 'state_id'],
            ],

            // altwaireb/laravel-countries.
            'countries' => [
                'driver'     => 'database',
                'connection' => null,
                'countries'  => ['table' => 'countries', 'key' => 'id', 'code' => 'iso2', 'name' => 'name', 'active' => 'is_active', 'soft_deletes' => true],
                'states'     => ['table' => 'states', 'key' => 'id', 'name' => 'name', 'country' => 'country_id', 'active' => 'is_active', 'soft_deletes' => true],
                'cities'     => ['table' => 'cities', 'key' => 'id', 'name' => 'name', 'country' => 'country_id', 'state' => 'state_id', 'active' => 'is_active', 'soft_deletes' => true],
            ],

            // By postal code (AddressPicker::postalCodeFirst()), one row per neighborhood:
            // 'sepomex' => [..., 'postal_codes' => ['table' => 'postal_codes', 'key' => 'id',
            //     'code' => 'code', 'name' => 'name', 'state' => 'state_id', 'city' => 'city_id']],

            // Your own source:
            // 'geo' => ['driver' => \App\Locations\GeoApiProvider::class, 'key' => env('GEO_API_KEY')],
        ],
    ],

    // ── Maps (MapPicker) ─────────────────────────────────────────── docs: maps
    'maps' => [
        // Who draws the map: leaflet | google | mapbox | maplibre. The app
        // registers the driver's library (registerKinetixMaps()).
        'driver' => env('KINETIX_MAPS_DRIVER', 'leaflet'),

        // Each driver's settings. They reach the browser: only public keys.
        'drivers' => [
            'leaflet' => [
                'tiles'       => env('KINETIX_MAPS_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
                'attribution' => '&copy; OpenStreetMap contributors',
                'max_zoom'    => 19,
            ],
            'google' => [
                'key'    => env('KINETIX_MAPS_GOOGLE_BROWSER_KEY'),
                'map_id' => env('KINETIX_MAPS_GOOGLE_MAP_ID'),
            ],
            'mapbox' => [
                'token' => env('KINETIX_MAPS_MAPBOX_PUBLIC_TOKEN'),
                'style' => env('KINETIX_MAPS_MAPBOX_STYLE', 'mapbox://styles/mapbox/streets-v12'),
            ],
            'maplibre' => [
                'style' => env('KINETIX_MAPS_MAPLIBRE_STYLE', 'https://demotiles.maplibre.org/style.json'),
            ],
        ],

        // Where an empty map opens ([lat, lng], zoom), and the zoom on a point.
        'center'     => [20.0, 0.0],
        'zoom'       => 2,
        'point_zoom' => 16,

        // "Use my location" warns that the pin is approximate when the device
        // may be off by more than these meters; null never warns.
        'precise_within' => 100,

        // The address search: a geocoders entry, or null to turn it off.
        'geocoder'  => env('KINETIX_MAPS_GEOCODER', 'nominatim'),
        'geocoders' => [
            'nominatim' => [
                'driver' => 'nominatim',
                'url'    => env('KINETIX_MAPS_NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
                'email'  => env('KINETIX_MAPS_NOMINATIM_EMAIL'),
            ],
            'google' => ['driver' => 'google', 'key' => env('KINETIX_MAPS_GOOGLE_SERVER_KEY')],
            'mapbox' => ['driver' => 'mapbox', 'token' => env('KINETIX_MAPS_MAPBOX_SERVER_TOKEN')],
        ],

        // Results per search; seconds answers stay cached (server, browser).
        'geocode_limit'    => 5,
        'geocode_cache'    => 86400,
        'browser_cache'    => 3600,
        'geocode_throttle' => '30,1',
    ],

    // ── Language switcher ───────────────────────────────────────── docs: locale
    // The choice lives in the session (and on the user with the migration);
    // the `kinetix.locale` middleware applies it.
    'locale' => [
        'enabled' => env('KINETIX_LOCALE_ENABLED', false),

        // code => label in its own language.
        'locales' => [
            'en' => 'English',
            'es' => 'Español',
            'de' => 'Deutsch',
            'fr' => 'Français',
            'pt' => 'Português',
            'ja' => '日本語',
            'ru' => 'Русский',
            'zh' => '中文',
        ],

        // Also save it in the user's `locale` column (`kinetix-locale-migrations`).
        'store_on_user' => env('KINETIX_LOCALE_STORE_ON_USER', true),

        'session_key' => 'kinetix.locale',

        // Region each language formats numbers and dates in (BCP-47); an app
        // on `es` for Mexico maps 'es' => 'es-MX'.
        'regions' => [
            // 'es' => 'es-MX',
        ],
    ],

    // ── Presence ──────────────────────────────────────────────── docs: presence
    // Who's online over a presence channel (needs broadcasting).
    'presence' => [
        'enabled' => env('KINETIX_PRESENCE_ENABLED', false),

        // Suffixed with the team id when teams are on (one room per team).
        'channel' => env('KINETIX_PRESENCE_CHANNEL', 'kinetix-presence'),

        // User attributes the other members see.
        'name_attribute'   => 'name',
        'avatar_attribute' => 'avatar_url',
    ],

    // ── Browser sessions ──────────────────────────────────────── docs: sessions
    // Lists devices and logs out the others; needs SESSION_DRIVER=database.
    'sessions' => [
        'enabled' => env('KINETIX_SESSIONS_ENABLED', false),

        // Ask for the password first (skipped for users without one).
        'require_password' => env('KINETIX_SESSIONS_REQUIRE_PASSWORD', true),
    ],

    // ── Wizards ─────────────────────────────────────────────────── docs: wizard
    // Gate routes until a wizard is completed: `kinetix.wizard:<slug>`.
    'wizards' => [
        'enabled' => env('KINETIX_WIZARDS_ENABLED', false),

        // Completion per user and team.
        'teams' => env('KINETIX_WIZARDS_TEAMS'),

        // slug => route, or ['route' => ..., 'scope' => 'user'|'team',
        // 'completed' => callback deciding from your data].
        'gates' => [
            // 'account-setup' => 'account.setup',
        ],
    ],

    // ── Feature flags ────────────────────────────────────── docs: feature-flags
    'features' => [
        'enabled' => env('KINETIX_FEATURES_ENABLED', false),
        // 'auto' uses laravel/pennant when installed, else 'native'.
        'driver' => env('KINETIX_FEATURES_DRIVER', 'auto'),
        // Resolve flags for the active team instead of the user.
        'teams' => env('KINETIX_FEATURES_TEAMS'),
    ],

    // ── Entitlements ──────────────────────────────────────── docs: entitlements
    // Only shares the `kinetix_entitlements` prop; KinetixEntitlements::allows()
    // and `kinetix.entitled` work regardless.
    'entitlements' => [
        'enabled' => env('KINETIX_ENTITLEMENTS_ENABLED', false),
    ],

    // ── Impersonation ─────────────────────────────────────── docs: impersonation
    'impersonation' => [
        'enabled' => env('KINETIX_IMPERSONATION_ENABLED', false),
        // A URL, or a callback given the session's user, returning one.
        'redirect_to'   => env('KINETIX_IMPERSONATION_REDIRECT', '/'),
        'redirect_back' => env('KINETIX_IMPERSONATION_REDIRECT_BACK', '/'),

        // Replaces the built-in guard: a callback given ($impersonator,
        // $target) returning bool. Start from passesBuiltInGuards().
        'can_impersonate' => null,

        // Users holding these can only be impersonated by someone who holds
        // them too (otherwise impersonation launders into role management).
        'protected_permissions' => ['roles.manage'],
    ],

    // ── Activity log ──────────────────────────────────────────── docs: activity
    'activity' => [
        'enabled' => env('KINETIX_ACTIVITY_ENABLED', false),

        // 'auto' uses spatie/laravel-activitylog when installed, else 'native'.
        'driver' => env('KINETIX_ACTIVITY_DRIVER', 'auto'),

        'teams'    => env('KINETIX_ACTIVITY_TEAMS'),
        'per_page' => env('KINETIX_ACTIVITY_PER_PAGE', 15),
        // Days kept by kinetix:activity:prune.
        'retention_days' => env('KINETIX_ACTIVITY_RETENTION_DAYS', 365),

        'max_per_page' => 100,

        // The feed's label for an event of your own: event => translation key
        // (or the text itself), e.g. ['approved' => 'activity.approved'].
        'event_labels' => [],
    ],

    // ── Billing (laravel/cashier) ────────────────────────────────── docs: billing
    'billing' => [
        'enabled'       => env('KINETIX_BILLING_ENABLED', false),
        'teams'         => env('KINETIX_BILLING_TEAMS'),
        'trial_generic' => env('KINETIX_BILLING_TRIAL_GENERIC', false),

        // No plan changes during a no-card trial (its own trial_plan can
        // still be subscribed).
        'lock_plans_during_trial' => env('KINETIX_BILLING_LOCK_PLANS_DURING_TRIAL', false),
        // The Cashier Billable model.
        'billable'   => env('KINETIX_BILLING_BILLABLE', 'App\\Models\\User'),
        'plan_model' => env('KINETIX_BILLING_PLAN_MODEL', 'Happones\\Kinetix\\Billing\\Plan'),

        // Cashier subscription "type".
        'subscription' => env('KINETIX_BILLING_SUBSCRIPTION', 'default'),

        // Plans load once per request; a `ttl` (seconds) keeps them between
        // requests (flushed on Plan model writes). Use a shared store on
        // several servers.
        'cache' => [
            'store' => env('KINETIX_BILLING_CACHE_STORE'),
            'ttl'   => env('KINETIX_BILLING_CACHE_TTL'),
        ],

        'currency'        => env('KINETIX_BILLING_CURRENCY', 'USD'),
        'currency_symbol' => env('KINETIX_BILLING_CURRENCY_SYMBOL', '$'),

        // Product label on downloaded invoices.
        'product' => env('KINETIX_BILLING_PRODUCT', 'Subscription'),

        // Invoice links go to Stripe's hosted PDF instead of the Kinetix route.
        'invoices_use_stripe_url' => env('KINETIX_BILLING_INVOICES_USE_STRIPE_URL', false),

        'view' => env('KINETIX_BILLING_VIEW', 'Billing/Index'),

        // Where `kinetix.plan` and the plan upsell send users; null = 403.
        'upgrade_url' => env('KINETIX_BILLING_UPGRADE_URL'),

        // Answer a plan denial yourself: [Class::class, 'method'] given
        // ($request, PlanFeatureUnavailableException $denial); null = the above.
        'upsell' => null,

        // Defaults for <KinetixPlanLock>; its props win.
        'lock' => [
            // card | overlay | banner | badge
            'variant' => env('KINETIX_BILLING_LOCK_VARIANT', 'card'),

            // The CTA opens the upgrade modal (false links to upgrade_url).
            'modal' => env('KINETIX_BILLING_LOCK_MODAL', true),

            'blur' => env('KINETIX_BILLING_LOCK_BLUR', true),

            // Plan pill next to the title ('Pro').
            'badge_label' => env('KINETIX_BILLING_LOCK_BADGE_LABEL'),
        ],

        // Callback given ($user), returning the billable; null = the user.
        'resolve_billable' => null,

        // Callback given ($user, $billable, 'view'|'manage') returning bool;
        // replaces the built-in rules.
        'authorize' => null,

        // Callback given ($billable, $plan, $priceId, $type) before a new
        // subscription is created; throw BillingActionException to refuse it.
        'before_new_subscription' => null,

        // Callback given ($billable, $plan) returning whether that billable may
        // pick the plan: the billing page lists those plans and subscribe takes
        // only those (or the plan it is already on). Null = active plans.
        'plan_available' => null,

        'auto_routes'  => env('KINETIX_BILLING_AUTO_ROUTES', false),
        'route_prefix' => env('KINETIX_BILLING_ROUTE_PREFIX', 'billing'),
        'route_name'   => env('KINETIX_BILLING_ROUTE_NAME', 'billing.'),
        'middleware'   => ['web', 'auth'],
    ],

    // ── Queue widget ─────────────────────────────────────────────── docs: queue
    // Horizon metrics when installed, else queue sizes + failed_jobs.
    'queue' => [
        'enabled' => env('KINETIX_QUEUE_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        // Watched without Horizon; connection null = default.
        'queues' => [
            ['connection' => null, 'queue' => 'default'],
        ],

        // ms
        'poll' => env('KINETIX_QUEUE_POLL', 5000),
    ],

    // ── Health widget (spatie/laravel-health) ────────────────────── docs: health
    'health' => [
        'enabled' => env('KINETIX_HEALTH_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        // ms
        'poll' => env('KINETIX_HEALTH_POLL', 30000),
    ],

    // ── Scheduled reports ──────────────────────────────────────── docs: reports
    // Mails an Exporter's file on a schedule (`kinetix:reports:send`).
    'reports' => [
        'enabled' => env('KINETIX_REPORTS_ENABLED', false),
    ],

    // ── Mail templates ────────────────────────────────────── docs: mail-templates
    // With teams on, a NULL-team template is the global default a team can override.
    'mail_templates' => [
        'enabled' => env('KINETIX_MAIL_TEMPLATES_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        'teams' => env('KINETIX_MAIL_TEMPLATES_TEAMS'),

        // Test emails go to 'self' (the user's address) or 'any'.
        'test_recipients' => env('KINETIX_MAIL_TEMPLATES_TEST_RECIPIENTS', 'self'),

        'test_throttle' => '5,1',
    ],

    // ── Mail layout ───────────────────────────────────────── docs: mail-templates
    // HTML emails go out inside your markdown mail layout; false = bare HTML.
    'mail' => [
        'layout' => env('KINETIX_MAIL_LAYOUT', true),
    ],

    // ── Cookie consent ──────────────────────────────────────── docs: cookie-consent
    'cookie_consent' => [
        'enabled' => env('KINETIX_COOKIE_CONSENT_ENABLED', false),

        'cookie_name' => env('KINETIX_COOKIE_CONSENT_COOKIE_NAME', 'kinetix_cookie_consent'),

        // Days before the bar asks again.
        'expiry_days' => env('KINETIX_COOKIE_CONSENT_EXPIRY_DAYS', 365),

        // Domain the choice is saved for, e.g. 'example.com' for every
        // subdomain; null = the current host only. Or [Class::class, 'method'].
        'domain' => env('KINETIX_COOKIE_CONSENT_DOMAIN'),

        // 'bottom' | 'top'.
        'position' => env('KINETIX_COOKIE_CONSENT_POSITION', 'bottom'),

        'policy_url' => env('KINETIX_COOKIE_CONSENT_POLICY_URL'),

        // The bar's text: a translation key or plain text; null = Kinetix's.
        'message' => null,

        // Optional cookie categories, each with its own switch in a Preferences
        // dialog: 'analytics' => ['label' => …, 'description' => …,
        // 'required' => false, 'services' => [...], 'cookies' => [...]].
        'categories' => [],
    ],

    // ── Reports center ────────────────────────────────────── docs: reports-center
    // Queued, tracked and schedulable CSV/XLSX reports.
    'reports_center' => [
        'enabled' => env('KINETIX_REPORTS_CENTER_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        // Where Report subclasses are discovered.
        'discover_path'      => app_path('Kinetix/Reports'),
        'discover_namespace' => 'App\\Kinetix\\Reports',

        // ms
        'poll' => env('KINETIX_REPORTS_CENTER_POLL', 5000),

        // Days a run and its file are kept (kinetix:report-runs:prune).
        'retention_days' => env('KINETIX_REPORTS_CENTER_RETENTION_DAYS', 7),

        // Launch, retry and run-now (one counter).
        'launch_throttle' => '10,1',
    ],

    // ── Confidential fields ──────────────────────────────────── docs: confidential
    // ConfidentialCast encrypts a column and masks it until the session unlocks it.
    'confidential' => [
        'enabled' => env('KINETIX_CONFIDENTIAL_ENABLED', false),

        // Who may open it when the app defines no gate: null = local only,
        // a permission name, or [Class::class, 'method'].
        'authorize' => null,

        // 'local' (APP_KEY) or a KeyManager class (your KMS or Vault).
        'key_manager' => env('KINETIX_CONFIDENTIAL_KEY_MANAGER', 'local'),

        // Minutes an unlock lasts.
        'reveal_ttl_minutes' => env('KINETIX_CONFIDENTIAL_REVEAL_TTL', 5),

        'require_password' => env('KINETIX_CONFIDENTIAL_REQUIRE_PASSWORD', true),

        // Trailing characters shown when masked.
        'mask_visible' => env('KINETIX_CONFIDENTIAL_MASK_VISIBLE', 4),

        // Minutes an unwrapped data key stays cached (spares KMS calls).
        'key_cache_ttl_minutes' => env('KINETIX_CONFIDENTIAL_KEY_CACHE_TTL', 10),

        // Still read older envelopes (v1, or bound to the column only). Set
        // false once kinetix:confidential:encrypt-existing re-wrapped them all.
        'legacy_envelopes' => env('KINETIX_CONFIDENTIAL_LEGACY_ENVELOPES', true),
    ],

];
