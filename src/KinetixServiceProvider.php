<?php

declare(strict_types=1);

namespace Happones\Kinetix;

use Closure;
use Happones\Kinetix\Accessibility\AccessibilityController;
use Happones\Kinetix\Accessibility\AccessibilityManager;
use Happones\Kinetix\Activity\ActivityController;
use Happones\Kinetix\Activity\ActivityLogger;
use Happones\Kinetix\Announcements\AnnouncementController;
use Happones\Kinetix\Announcements\AnnouncementManager;
use Happones\Kinetix\Api\ApiLogController;
use Happones\Kinetix\Api\Middleware\LogApiRequest;
use Happones\Kinetix\Billing\BillingManager;
use Happones\Kinetix\Billing\BillingRoutes;
use Happones\Kinetix\Billing\Middleware\EnsurePlanCapability;
use Happones\Kinetix\Billing\Middleware\PlanFeatureMiddleware;
use Happones\Kinetix\Calendar\CalendarMoveController;
use Happones\Kinetix\Channels\Channel;
use Happones\Kinetix\Channels\ChannelController;
use Happones\Kinetix\Channels\ChannelManager;
use Happones\Kinetix\Channels\ChannelWebhookController;
use Happones\Kinetix\Channels\ChannelWebhookLog;
use Happones\Kinetix\Channels\ChannelWebhookLogController;
use Happones\Kinetix\Channels\Events\ChannelMessageDeleted;
use Happones\Kinetix\Channels\Events\ChannelMessageReceived;
use Happones\Kinetix\Channels\Events\ChannelMessageSent;
use Happones\Kinetix\Channels\Events\ChannelMessageStatusUpdated;
use Happones\Kinetix\Channels\Evolution\EvolutionClientGateway;
use Happones\Kinetix\Channels\Evolution\EvolutionGateway;
use Happones\Kinetix\Commands\ActivityPruneCommand;
use Happones\Kinetix\Commands\ActivityRedactCommand;
use Happones\Kinetix\Commands\ApiLogsPruneCommand;
use Happones\Kinetix\Commands\ChannelsSyncCommand;
use Happones\Kinetix\Commands\ChannelWebhooksPruneCommand;
use Happones\Kinetix\Commands\ConfidentialEncryptExistingCommand;
use Happones\Kinetix\Commands\ConfidentialRotateKeyCommand;
use Happones\Kinetix\Commands\DispatchDueReportSchedulesCommand;
use Happones\Kinetix\Commands\DocsCheckCommand;
use Happones\Kinetix\Commands\DocsExportCommand;
use Happones\Kinetix\Commands\DocsTranslateCommand;
use Happones\Kinetix\Commands\DoctorCommand;
use Happones\Kinetix\Commands\ExportsPruneCommand;
use Happones\Kinetix\Commands\FixKeyColumnsCommand;
use Happones\Kinetix\Commands\FlowsResumeCommand;
use Happones\Kinetix\Commands\HelpScreenshotsCommand;
use Happones\Kinetix\Commands\HelpStatusCommand;
use Happones\Kinetix\Commands\InstallCommand;
use Happones\Kinetix\Commands\MakeActionCommand;
use Happones\Kinetix\Commands\MakeBillingCommand;
use Happones\Kinetix\Commands\MakeDocsPageCommand;
use Happones\Kinetix\Commands\MakeExporterCommand;
use Happones\Kinetix\Commands\MakeFormCommand;
use Happones\Kinetix\Commands\MakeHelpPageCommand;
use Happones\Kinetix\Commands\MakeImporterCommand;
use Happones\Kinetix\Commands\MakeInfolistCommand;
use Happones\Kinetix\Commands\MakeNotificationCommand;
use Happones\Kinetix\Commands\MakePageCommand;
use Happones\Kinetix\Commands\MakeRelationManagerCommand;
use Happones\Kinetix\Commands\MakeReportCommand;
use Happones\Kinetix\Commands\MakeResourceCommand;
use Happones\Kinetix\Commands\MakeRolesPageCommand;
use Happones\Kinetix\Commands\MakeSettingsPageCommand;
use Happones\Kinetix\Commands\MakeTableCommand;
use Happones\Kinetix\Commands\OptimizeClearCommand;
use Happones\Kinetix\Commands\OptimizeCommand;
use Happones\Kinetix\Commands\PermissionsSyncCommand;
use Happones\Kinetix\Commands\ReportRunsPruneCommand;
use Happones\Kinetix\Commands\RoutesCommand;
use Happones\Kinetix\Commands\SendNotificationCommand;
use Happones\Kinetix\Commands\SendReportsCommand;
use Happones\Kinetix\Commands\UpgradeCommand;
use Happones\Kinetix\Commands\WebhooksEncryptSecretsCommand;
use Happones\Kinetix\Commands\WebhooksPruneCommand;
use Happones\Kinetix\Comments\CommentController;
use Happones\Kinetix\Comments\CommentManager;
use Happones\Kinetix\Comments\CommentRegistry;
use Happones\Kinetix\Confidential\ConfidentialBinding;
use Happones\Kinetix\Confidential\ConfidentialController;
use Happones\Kinetix\Confidential\ConfidentialManager;
use Happones\Kinetix\Confidential\KeyManagers\KeyManager;
use Happones\Kinetix\Confidential\KeyManagers\LocalKeyManager;
use Happones\Kinetix\ConnectedAccounts\ConnectedAccountController;
use Happones\Kinetix\ConnectedAccounts\ConnectedAccountManager;
use Happones\Kinetix\ConnectedAccounts\ConnectedAccountProviderRegistry;
use Happones\Kinetix\Credentials\IdentityResolver;
use Happones\Kinetix\Credentials\Middleware\EnsurePasswordIsCurrent;
use Happones\Kinetix\Credentials\PasswordController;
use Happones\Kinetix\Credentials\PasswordObserver;
use Happones\Kinetix\Credentials\PasswordPolicy;
use Happones\Kinetix\Data\AccessibilityData;
use Happones\Kinetix\Developers\DevelopersController;
use Happones\Kinetix\Dismissals\DismissalController;
use Happones\Kinetix\Dismissals\KinetixDismissals;
use Happones\Kinetix\Docs\DocsController;
use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Docs\Middleware\ServeConsoleRequest;
use Happones\Kinetix\Docs\OpenApi\ApiReferences;
use Happones\Kinetix\Docs\OpenApi\Exports\ReferenceExports;
use Happones\Kinetix\Docs\OpenApi\ScrambleSource;
use Happones\Kinetix\Entitlements\EntitlementRegistry;
use Happones\Kinetix\Entitlements\Middleware\EnsureEntitled;
use Happones\Kinetix\Exports\ExportController;
use Happones\Kinetix\Exports\ExportRunController;
use Happones\Kinetix\Features\FeatureManager;
use Happones\Kinetix\Features\Middleware\EnsureFeature;
use Happones\Kinetix\Flash\FlashController;
use Happones\Kinetix\Flash\KinetixFlash;
use Happones\Kinetix\Flows\FlowController;
use Happones\Kinetix\Flows\FlowEngine;
use Happones\Kinetix\Flows\FlowInboxController;
use Happones\Kinetix\Flows\NodeRegistry;
use Happones\Kinetix\Forms\FormRecomputeController;
use Happones\Kinetix\Forms\SearchController;
use Happones\Kinetix\Forms\SearchScope;
use Happones\Kinetix\Forms\TableRepeaterController;
use Happones\Kinetix\Forms\UploadController;
use Happones\Kinetix\Gdpr\Events\GdprPurged;
use Happones\Kinetix\Gdpr\GdprController;
use Happones\Kinetix\Gdpr\GdprManager;
use Happones\Kinetix\Gdpr\GdprRegistry;
use Happones\Kinetix\Health\HealthController;
use Happones\Kinetix\Health\HealthMetrics;
use Happones\Kinetix\Help\HelpController;
use Happones\Kinetix\Help\HelpManager;
use Happones\Kinetix\Help\HelpSpotlightSource;
use Happones\Kinetix\Http\Middleware\RefreshKinetixSharedProps;
use Happones\Kinetix\Http\Middleware\ShareKinetixProps;
use Happones\Kinetix\Impersonation\ImpersonationController;
use Happones\Kinetix\Impersonation\ImpersonationManager;
use Happones\Kinetix\Impersonation\Middleware\DenyWhileImpersonating;
use Happones\Kinetix\Imports\ImportController;
use Happones\Kinetix\Inbox\ChannelAgentController;
use Happones\Kinetix\Inbox\Events\ConversationMessageCreated;
use Happones\Kinetix\Inbox\Events\ConversationReplied;
use Happones\Kinetix\Inbox\InboxController;
use Happones\Kinetix\Inbox\InboxManager;
use Happones\Kinetix\Inbox\QuickReplyController;
use Happones\Kinetix\Inbox\RecordInboxActivity;
use Happones\Kinetix\Kanban\KanbanMoveController;
use Happones\Kinetix\Locale\LocaleController;
use Happones\Kinetix\Locale\LocaleManager;
use Happones\Kinetix\Locale\Middleware\SetKinetixLocale;
use Happones\Kinetix\Locations\KinetixLocations;
use Happones\Kinetix\Locations\LocationController;
use Happones\Kinetix\Mail\MailTemplateController;
use Happones\Kinetix\Maps\GeocodeController;
use Happones\Kinetix\Maps\KinetixMaps;
use Happones\Kinetix\Markdown\Highlighting\CodeHighlighter;
use Happones\Kinetix\Markdown\Highlighting\PhikiHighlighter;
use Happones\Kinetix\Markdown\MarkdownRenderer;
use Happones\Kinetix\Media\MediaManager;
use Happones\Kinetix\Membership\MembershipController;
use Happones\Kinetix\NotificationPreferences\NotificationPreferenceController;
use Happones\Kinetix\NotificationPreferences\NotificationPreferenceManager;
use Happones\Kinetix\NotificationPreferences\NotificationTypeRegistry;
use Happones\Kinetix\NotificationRouting\NotificationGroupController;
use Happones\Kinetix\NotificationRouting\NotificationRoutingController;
use Happones\Kinetix\NotificationRouting\RemovePurgedMember;
use Happones\Kinetix\Notifications\Notification;
use Happones\Kinetix\Notifications\NotificationController;
use Happones\Kinetix\Notifications\NotificationFeed;
use Happones\Kinetix\Onboarding\OnboardingController;
use Happones\Kinetix\Onboarding\OnboardingManager;
use Happones\Kinetix\Onboarding\OnboardingStepRegistry;
use Happones\Kinetix\Pdf\PdfTemplateController;
use Happones\Kinetix\Pdf\PdfTemplateRegistry;
use Happones\Kinetix\Permissions\Feature;
use Happones\Kinetix\Permissions\Middleware\SetPermissionsTeam;
use Happones\Kinetix\Permissions\PermissionController;
use Happones\Kinetix\Permissions\PermissionRegistry;
use Happones\Kinetix\Permissions\SuperAdmin;
use Happones\Kinetix\Permissions\TeamOwner;
use Happones\Kinetix\Presence\PresenceManager;
use Happones\Kinetix\Query\SearchTerm;
use Happones\Kinetix\Queue\QueueController;
use Happones\Kinetix\Queue\QueueMetrics;
use Happones\Kinetix\Reports\ReportRegistry;
use Happones\Kinetix\ReportsCenter\ReportRegistry as ReportsCenterRegistry;
use Happones\Kinetix\ReportsCenter\ReportRunController;
use Happones\Kinetix\ReportsCenter\ReportRunDispatcher;
use Happones\Kinetix\ReportsCenter\ReportScheduleController;
use Happones\Kinetix\ReportsCenter\ReportTypeController;
use Happones\Kinetix\Resources\RelationManagerController;
use Happones\Kinetix\SavedViews\SavedViewController;
use Happones\Kinetix\SavedViews\SavedViewManager;
use Happones\Kinetix\Sessions\BrowserSessionManager;
use Happones\Kinetix\Sessions\SessionController;
use Happones\Kinetix\Settings\KinetixSettings;
use Happones\Kinetix\Settings\SettingsController;
use Happones\Kinetix\Settings\SettingsManager;
use Happones\Kinetix\Settings\SettingsPage;
use Happones\Kinetix\Settings\SettingsRegistry;
use Happones\Kinetix\Spotlight\SpotlightController;
use Happones\Kinetix\Spotlight\SpotlightRegistry;
use Happones\Kinetix\Support\BootWarnings;
use Happones\Kinetix\Support\ConfigCallback;
use Happones\Kinetix\Support\CookieConsent;
use Happones\Kinetix\Support\DisplayTimezone;
use Happones\Kinetix\Support\HostKeys;
use Happones\Kinetix\Support\KinetixConfig;
use Happones\Kinetix\Support\KinetixLocale;
use Happones\Kinetix\Support\KinetixLookupSlots;
use Happones\Kinetix\Support\KinetixSchedule;
use Happones\Kinetix\Support\KinetixSharedProps;
use Happones\Kinetix\Support\KinetixStateReset;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\KinetixThrottle;
use Happones\Kinetix\Support\KinetixTimezone;
use Happones\Kinetix\Support\KinetixWording;
use Happones\Kinetix\Support\LogFilters;
use Happones\Kinetix\Support\ModuleAccess;
use Happones\Kinetix\Support\WeeklySchedule;
use Happones\Kinetix\Tables\AggregatesController;
use Happones\Kinetix\Tables\BulkActionController;
use Happones\Kinetix\Tables\FormActionController;
use Happones\Kinetix\Tables\RecordModalController;
use Happones\Kinetix\Tables\TableWriteController;
use Happones\Kinetix\Tags\TagController;
use Happones\Kinetix\Tags\TagManager;
use Happones\Kinetix\Tags\TagRegistry;
use Happones\Kinetix\Teams\Middleware\EnsureUserHasTeam;
use Happones\Kinetix\Teams\NoTeamController;
use Happones\Kinetix\Teams\NoTeamDestination;
use Happones\Kinetix\Teams\TeamSwitcherController;
use Happones\Kinetix\Teams\TeamSwitcherManager;
use Happones\Kinetix\Tokens\EnsureTokenTeam;
use Happones\Kinetix\Tokens\TokenController;
use Happones\Kinetix\Tokens\TokenScopeRegistry;
use Happones\Kinetix\Tours\TourController;
use Happones\Kinetix\Tours\TourRegistry;
use Happones\Kinetix\Tours\TourState;
use Happones\Kinetix\Webhooks\LogSpatieWebhookCall;
use Happones\Kinetix\Webhooks\WebhookController;
use Happones\Kinetix\Webhooks\WebhookDispatcher;
use Happones\Kinetix\Webhooks\WebhookEventRegistry;
use Happones\Kinetix\Wizards\Middleware\EnsureWizardCompleted;
use Happones\Kinetix\Wizards\WizardController;
use Happones\Kinetix\Wizards\WizardManager;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Foundation\CachesConfiguration;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Events\VendorTagPublished;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Http\Kernel as FoundationHttpKernel;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Octane\Events\RequestReceived as OctaneRequestReceived;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Spatie\Permission\PermissionRegistrar;
use Spatie\WebhookServer\Events\WebhookCallFailedEvent;
use Spatie\WebhookServer\Events\WebhookCallSucceededEvent;

class KinetixServiceProvider extends ServiceProvider
{
    /**
     * The fallback message of `kinetix_weekly_schedule`: a sentinel the
     * validator replacer translates at failure time.
     */
    private const WEEKLY_SCHEDULE_FALLBACK = 'kinetix.validation_weekly_schedule';

    /** Whether the app serves cached routes; read once per boot. */
    private ?bool $routesCached = null;

    /**
     * The package defaults under the app's `config/kinetix.php`, key by key
     * (see KinetixConfig). A cached config already holds the merged result.
     */
    protected function mergeKinetixConfig(): void
    {
        if ($this->app instanceof CachesConfiguration && $this->app->configurationIsCached()) {
            return;
        }

        $config = $this->app->make('config');

        $config->set('kinetix', KinetixConfig::merge(
            require __DIR__.'/../config/kinetix.php',
            (array) $config->get('kinetix', []),
        ));
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeKinetixConfig();

        // The permission registry accumulates feature definitions app-wide, and
        // optionally auto-discovers `Resource` subclasses from a conventional
        // directory (config-driven, mirrors the Reports Center below).
        $this->app->singleton(PermissionRegistry::class, function (): PermissionRegistry {
            $registry = new PermissionRegistry;

            $discoverPath = config('kinetix.permissions.discover_path');

            if ($discoverPath !== null) {
                $registry->discoverResources(
                    (string) $discoverPath,
                    (string) config('kinetix.permissions.discover_namespace', 'App\\Kinetix\\Resources'),
                );
            }

            return $registry;
        });
        $this->app->singleton(PdfTemplateRegistry::class);

        // Scoped, not a singleton: it memoizes lookups, which must not outlive
        // the request under Octane.
        $this->app->scoped(KinetixLocations::class);
        $this->app->scoped(KinetixMaps::class);

        // The settings store + page registry are app-wide singletons.
        $this->app->singleton(SettingsManager::class);
        $this->app->singleton(SettingsRegistry::class);

        // The activity logger (audit trail + event spine).
        $this->app->singleton(ActivityLogger::class);

        // The impersonation manager (log in as user).
        $this->app->singleton(ImpersonationManager::class);

        // The feature-flag manager (pennant bridge / native evaluator).
        $this->app->singleton(FeatureManager::class);

        // The entitlement registry (flags × plan × limits × permissions).
        $this->app->singleton(EntitlementRegistry::class);

        // The password lifecycle (expiry, history, forced change).
        $this->app->singleton(PasswordPolicy::class);

        // Login identity (which fields resolve to a user).
        $this->app->singleton(IdentityResolver::class);

        // The spotlight source registry (command palette), with optional
        // directory auto-discovery of `SpotlightSource` implementations.
        $this->app->singleton(SpotlightRegistry::class, function (): SpotlightRegistry {
            $registry = new SpotlightRegistry;

            $discoverPath = config('kinetix.spotlight.discover_path');

            if ($discoverPath !== null) {
                $registry->discover(
                    (string) $discoverPath,
                    (string) config('kinetix.spotlight.discover_namespace', 'App\\Kinetix\\Spotlight'),
                );
            }

            return $registry;
        });

        // Markdown for app-shipped content (help articles, docs), with code
        // highlighted by Phiki when it's installed and highlighting is on.
        $this->app->singleton(MarkdownRenderer::class, fn ($app): MarkdownRenderer => new MarkdownRenderer(
            $app->bound(CodeHighlighter::class) ? $app->make(CodeHighlighter::class) : $this->defaultHighlighter(),
        ));

        // The webhook event registry + dispatcher.
        $this->app->singleton(WebhookEventRegistry::class);
        $this->app->singleton(WebhookDispatcher::class);

        // The channel drivers' registry, and the Evolution API seam behind
        // WhatsApp lines (bind your own EvolutionGateway to replace it).
        $this->app->singleton(ChannelManager::class);
        $this->app->singleton(InboxManager::class);
        $this->app->singleton(NodeRegistry::class);
        $this->app->bindIf(EvolutionGateway::class, EvolutionClientGateway::class);

        // The developer-token scope registry, seeded from config.
        $this->app->singleton(TokenScopeRegistry::class, function (): TokenScopeRegistry {
            $registry = new TokenScopeRegistry;
            $registry->register((array) config('kinetix.tokens.scopes', []));
            $registry->defaults(array_values(array_map(strval(...), (array) config('kinetix.tokens.default_scopes', []))));

            return $registry;
        });

        // The onboarding step registry + checklist manager.
        $this->app->singleton(OnboardingStepRegistry::class);
        $this->app->singleton(OnboardingManager::class);

        // The product-tour catalog (declared per module, shared to the
        // global <KinetixTours /> host).
        $this->app->singleton(TourRegistry::class);

        // The wizard completion manager (backs the gating middleware).
        $this->app->singleton(WizardManager::class);

        // The GDPR data-section registry + manager.
        $this->app->singleton(GdprRegistry::class);
        $this->app->singleton(GdprManager::class);

        // The accessibility preferences manager.
        $this->app->singleton(AccessibilityManager::class);

        // The connected-accounts provider registry (seeded from config) + manager.
        $this->app->singleton(ConnectedAccountProviderRegistry::class, function (): ConnectedAccountProviderRegistry {
            $registry = new ConnectedAccountProviderRegistry;
            $registry->register((array) config('kinetix.connected_accounts.providers', []));

            return $registry;
        });
        $this->app->singleton(ConnectedAccountManager::class);

        // The browser-sessions manager (reads Laravel's sessions table).
        $this->app->singleton(BrowserSessionManager::class);

        // The comments allowlist registry + manager.
        $this->app->singleton(CommentRegistry::class);
        $this->app->singleton(CommentManager::class);

        // The tags allowlist registry + manager.
        $this->app->singleton(TagRegistry::class);
        $this->app->singleton(TagManager::class);

        // The notification-type registry (seeded from config) + preference manager.
        $this->app->singleton(NotificationTypeRegistry::class, function (): NotificationTypeRegistry {
            $registry = new NotificationTypeRegistry;
            $registry->register((array) config('kinetix.notification_preferences.types', []));

            return $registry;
        });
        $this->app->singleton(NotificationPreferenceManager::class);

        // The saved-views manager (per-user table presets).
        $this->app->singleton(SavedViewManager::class);

        // The announcements manager (feed + per-user unread tracking).
        $this->app->singleton(AnnouncementManager::class);

        // The locale manager (language switcher: resolve/apply/persist).
        $this->app->singleton(LocaleManager::class);

        // The team-switcher manager (resolves teams + switch URLs by convention).
        $this->app->singleton(TeamSwitcherManager::class);

        // The presence manager (online indicators over a presence channel).
        $this->app->singleton(PresenceManager::class);

        // The queue-metrics reader (Horizon-aware, with a driver fallback).
        $this->app->singleton(QueueMetrics::class);

        // The health-metrics reader (spatie/laravel-health, guarded).
        $this->app->singleton(HealthMetrics::class);

        // The media manager (spatie/laravel-medialibrary bridge, guarded).
        $this->app->singleton(MediaManager::class);

        // The scheduled-reports registry (definitions registered app-side).
        $this->app->singleton(ReportRegistry::class);

        // The Reports Center registry: manual registration + directory
        // auto-discovery of `Report` subclasses (see registerReportsCenter()).
        $this->app->singleton(ReportsCenterRegistry::class, function (): ReportsCenterRegistry {
            $registry = new ReportsCenterRegistry;
            $registry->discover(
                (string) config('kinetix.reports_center.discover_path', app_path('Kinetix/Reports')),
                (string) config('kinetix.reports_center.discover_namespace', 'App\\Kinetix\\Reports'),
            );

            return $registry;
        });
        $this->app->singleton(ReportRunDispatcher::class);

        // Confidential fields: 'local' (zero-dependency, wraps keys via the
        // app's own APP_KEY) or a host-supplied class implementing KeyManager
        // (e.g. their own AWS/GCP KMS or Vault Transit binding).
        $this->app->bind(KeyManager::class, function () {
            $driver = (string) config('kinetix.confidential.key_manager', 'local');

            return $driver === 'local' ? new LocalKeyManager : $this->app->make($driver);
        });
        $this->app->singleton(ConfidentialManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->validateEnvironment();

        // Before any `auth:<guard>` middleware changes the default guard.
        HostKeys::rememberDefaultGuard();

        // Named limiters for the sensitive endpoints. Registered on every
        // boot, outside the route blocks: cached routes still name them.
        KinetixThrottle::register();

        // Register package translation namespace
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'kinetix');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'kinetix');

        // Blueprint macro: add the password-lifecycle columns to ANY table, so
        // a non-User authenticatable (a `clients`/`customers` table backing a
        // credential profile) gets the same `password_changed_at` +
        // `must_change_password` the policy reads — no bespoke migration.
        //
        //     Schema::table('clients', fn (Blueprint $t) => $t->kinetixPasswordColumns());
        if (! Blueprint::hasMacro('kinetixPasswordColumns')) {
            Blueprint::macro('kinetixPasswordColumns', function (): void {
                /** @var Blueprint $this */
                $this->timestamp('password_changed_at')->nullable();
                $this->boolean('must_change_password')->default(false);
            });

            Blueprint::macro('dropKinetixPasswordColumns', function (): void {
                /** @var Blueprint $this */
                $this->dropColumn(['password_changed_at', 'must_change_password']);
            });
        }

        // Re-sends the kept shared props after a successful Kinetix write
        // (added to the source modules' routes by moduleMiddleware()).
        $this->app['router']->aliasMiddleware('kinetix.shared-props', RefreshKinetixSharedProps::class);

        // Caps the lookups one user has in flight (off unless
        // `kinetix.search.concurrency` is set). Registered outside the route
        // groups so a cached route can always resolve the alias.
        $this->app['router']->aliasMiddleware(KinetixLookupSlots::ALIAS, KinetixLookupSlots::class);

        // Weekly business-hours structure (the BusinessHours field seeds it;
        // usable on any host validator too). String-registered so it survives
        // the string-rule pipeline fields serialize through.
        //
        // The message is translated when a value FAILS, in the locale of that
        // request: translating it here loaded the whole `kinetix` lang file on
        // every request and froze the message in the boot locale. The fallback
        // is a sentinel the replacer swaps; a host's own
        // `validation.kinetix_weekly_schedule` line or an inline custom
        // message replaces it before the replacer runs, and stays as it is.
        Validator::extend(
            'kinetix_weekly_schedule',
            static fn ($attribute, $value): bool => WeeklySchedule::validate($value),
            self::WEEKLY_SCHEDULE_FALLBACK,
        );

        Validator::replacer('kinetix_weekly_schedule', static function (string $message, string $attribute, string $rule, array $parameters, $validator): string {
            if ($message !== self::WEEKLY_SCHEDULE_FALLBACK) {
                return $message;
            }

            $replace = ['attribute' => $validator->getDisplayableAttribute($attribute)];
            $line    = __(self::WEEKLY_SCHEDULE_FALLBACK, $replace);

            // The app's published copy first, else the package's own.
            if ($line === self::WEEKLY_SCHEDULE_FALLBACK) {
                $line = __('kinetix::'.self::WEEKLY_SCHEDULE_FALLBACK, $replace);
            }

            return is_string($line) ? $line : self::WEEKLY_SCHEDULE_FALLBACK;
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeNotificationCommand::class,
                SendNotificationCommand::class,
                MakeResourceCommand::class,
                MakeRolesPageCommand::class,
                MakeHelpPageCommand::class,
                MakeDocsPageCommand::class,
                DocsCheckCommand::class,
                DocsTranslateCommand::class,
                DocsExportCommand::class,
                HelpScreenshotsCommand::class,
                HelpStatusCommand::class,
                MakeActionCommand::class,
                MakeTableCommand::class,
                MakeFormCommand::class,
                MakeInfolistCommand::class,
                MakeImporterCommand::class,
                MakeExporterCommand::class,
                MakeRelationManagerCommand::class,
                MakeBillingCommand::class,
                MakeSettingsPageCommand::class,
                MakePageCommand::class,
                ActivityPruneCommand::class,
                WebhooksPruneCommand::class,
                WebhooksEncryptSecretsCommand::class,
                ActivityRedactCommand::class,
                ChannelsSyncCommand::class,
                FlowsResumeCommand::class,
                SendReportsCommand::class,
                PermissionsSyncCommand::class,
                ApiLogsPruneCommand::class,
                ChannelWebhooksPruneCommand::class,
                MakeReportCommand::class,
                DispatchDueReportSchedulesCommand::class,
                ReportRunsPruneCommand::class,
                ExportsPruneCommand::class,
                ConfidentialRotateKeyCommand::class,
                ConfidentialEncryptExistingCommand::class,
                UpgradeCommand::class,
                InstallCommand::class,
                RoutesCommand::class,
                DoctorCommand::class,
                FixKeyColumnsCommand::class,
                OptimizeCommand::class,
                OptimizeClearCommand::class,
            ]);

            // `php artisan optimize` / `optimize:clear` run them.
            $this->optimizes(optimize: 'kinetix:optimize', clear: 'kinetix:optimize-clear', key: 'kinetix');

            // Publish config: a short file for the app's own values (merged
            // over the defaults key by key), or the full reference.
            $this->publishes([
                __DIR__.'/../config/stubs/kinetix.php' => config_path('kinetix.php'),
            ], 'kinetix-config');
            $this->publishes([
                __DIR__.'/../config/kinetix.php' => config_path('kinetix.php'),
            ], 'kinetix-config-full');

            // Publish the Help Center screenshot runner into the host so its
            // ESM `import 'playwright'` resolves against the HOST node_modules
            // (a vendor copy breaks under symlinked path repositories).
            $this->publishes([
                __DIR__.'/../scripts/help-screenshots.mjs' => base_path('scripts/kinetix-help-screenshots.mjs'),
            ], 'kinetix-help-screenshots');

            // Publish components. The TypeScript declarations land in
            // `types/kinetix.ts` — NOT `types/index.ts`, which in the Laravel
            // starter kits is the app's own barrel (re-exporting ./auth, ./teams,
            // …). Overwriting that file used to silently strip those re-exports:
            // `@/types` still resolved, so TypeScript degraded to `any` instead
            // of erroring, and whole component prop contracts stopped being
            // checked with nothing to show for it.
            // `icons` and `plugins` are not optional extras: published components
            // import `@/icons/kinetixBrands` (Connected Accounts' provider
            // glyphs) and the docs tell hosts to register `@/plugins/kinetix*`.
            // Leaving either out of this map made the host's Vite build fail on
            // an unresolvable import.
            $this->publishes([
                __DIR__.'/../resources/js/components'       => resource_path('js/components/kinetix'),
                __DIR__.'/../resources/js/composables'      => resource_path('js/composables'),
                __DIR__.'/../resources/js/stores'           => resource_path('js/stores'),
                __DIR__.'/../resources/js/plugins'          => resource_path('js/plugins'),
                __DIR__.'/../resources/js/icons'            => resource_path('js/icons'),
                __DIR__.'/../resources/js/types/kinetix.ts' => resource_path('js/types/kinetix.ts'),
            ], 'kinetix-components');

            // Publish translations directly into Laravel lang directory so
            // generators can pick them up — limited to the locales selected in
            // `kinetix.translations.locales` (null/empty = all shipped).
            $this->publishes($this->translationPublishMap(), 'kinetix-translations');

            // The app's own words go back in after every publish.
            Event::listen(VendorTagPublished::class, static function (VendorTagPublished $event): void {
                foreach (KinetixWording::applyTo($event->paths) as $problem) {
                    fwrite(STDERR, "Kinetix translations: {$problem}.".PHP_EOL);
                }
            });

            // Publish the fallback shadcn design tokens (only needed if the app
            // doesn't already define them, e.g. outside a shadcn-vue starter kit).
            $this->publishes([
                __DIR__.'/../resources/css/kinetix.css' => resource_path('css/kinetix.css'),
            ], 'kinetix-styles');

            // Publish the optional Billing module's plans migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000000_create_kinetix_plans_table.php'              => database_path('migrations/2026_01_01_000000_create_kinetix_plans_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000027_create_kinetix_usage_tables.php'             => database_path('migrations/2026_01_01_000027_create_kinetix_usage_tables.php'),
                __DIR__.'/../database/migrations/2026_01_01_000070_add_other_prices_to_kinetix_plans_table.php' => database_path('migrations/2026_01_01_000070_add_other_prices_to_kinetix_plans_table.php'),
            ], 'kinetix-billing-migrations');

            // Publish the optional Membership module's provisions migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000001_create_kinetix_member_provisions_table.php' => database_path('migrations/2026_01_01_000001_create_kinetix_member_provisions_table.php'),
            ], 'kinetix-membership-migrations');

            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000032_create_kinetix_password_history_table.php'                      => database_path('migrations/2026_01_01_000032_create_kinetix_password_history_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000033_add_kinetix_password_fields_to_users_table.php'                 => database_path('migrations/2026_01_01_000033_add_kinetix_password_fields_to_users_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000038_add_authenticatable_type_to_kinetix_password_history_table.php' => database_path('migrations/2026_01_01_000038_add_authenticatable_type_to_kinetix_password_history_table.php'),
            ], 'kinetix-credentials-migrations');

            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000034_add_kinetix_identity_fields_to_users_table.php' => database_path('migrations/2026_01_01_000034_add_kinetix_identity_fields_to_users_table.php'),
            ], 'kinetix-identity-migrations');

            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000035_add_identifiers_to_kinetix_member_provisions_table.php' => database_path('migrations/2026_01_01_000035_add_identifiers_to_kinetix_member_provisions_table.php'),
            ], 'kinetix-membership-migrations');

            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000053_add_fields_to_kinetix_member_provisions_table.php' => database_path('migrations/2026_01_01_000053_add_fields_to_kinetix_member_provisions_table.php'),
            ], 'kinetix-membership-migrations');

            // Publish the optional Settings module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000002_create_kinetix_settings_table.php' => database_path('migrations/2026_01_01_000002_create_kinetix_settings_table.php'),
            ], 'kinetix-settings-migrations');

            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000023_create_kinetix_tour_state_table.php'           => database_path('migrations/2026_01_01_000023_create_kinetix_tour_state_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000064_add_user_type_to_kinetix_tour_state_table.php' => database_path('migrations/2026_01_01_000064_add_user_type_to_kinetix_tour_state_table.php'),
            ], 'kinetix-tours-migrations');

            // Publish the optional Activity module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000003_create_kinetix_activity_table.php'                    => database_path('migrations/2026_01_01_000003_create_kinetix_activity_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000045_add_team_created_index_to_kinetix_activity_table.php' => database_path('migrations/2026_01_01_000045_add_team_created_index_to_kinetix_activity_table.php'),
            ], 'kinetix-activity-migrations');

            // Publish the optional Webhooks module's migrations.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000004_create_kinetix_webhook_endpoints_table.php'                   => database_path('migrations/2026_01_01_000004_create_kinetix_webhook_endpoints_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000005_create_kinetix_webhook_logs_table.php'                        => database_path('migrations/2026_01_01_000005_create_kinetix_webhook_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000047_add_endpoint_created_index_to_kinetix_webhook_logs_table.php' => database_path('migrations/2026_01_01_000047_add_endpoint_created_index_to_kinetix_webhook_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000051_widen_secret_on_kinetix_webhook_endpoints_table.php'          => database_path('migrations/2026_01_01_000051_widen_secret_on_kinetix_webhook_endpoints_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table.php'               => database_path('migrations/2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table.php'),
            ], 'kinetix-webhooks-migrations');

            // Publish the optional Channels module's migration (linked lines).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000041_create_kinetix_channels_table.php'                  => database_path('migrations/2026_01_01_000041_create_kinetix_channels_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000052_widen_webhook_secret_on_kinetix_channels_table.php' => database_path('migrations/2026_01_01_000052_widen_webhook_secret_on_kinetix_channels_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000061_create_kinetix_channel_webhook_logs_table.php'      => database_path('migrations/2026_01_01_000061_create_kinetix_channel_webhook_logs_table.php'),
            ], 'kinetix-channels-migrations');

            // Publish the optional Inbox module's migration (conversations).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000042_create_kinetix_inbox_tables.php'                   => database_path('migrations/2026_01_01_000042_create_kinetix_inbox_tables.php'),
                __DIR__.'/../database/migrations/2026_01_01_000044_create_kinetix_quick_replies_table.php'            => database_path('migrations/2026_01_01_000044_create_kinetix_quick_replies_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000049_add_list_index_to_kinetix_conversations_table.php' => database_path('migrations/2026_01_01_000049_add_list_index_to_kinetix_conversations_table.php'),
            ], 'kinetix-inbox-migrations');

            // Publish the optional Flows module's migration (bots).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000043_create_kinetix_flows_tables.php' => database_path('migrations/2026_01_01_000043_create_kinetix_flows_tables.php'),
            ], 'kinetix-flows-migrations');

            // Publish the optional Onboarding module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000006_create_kinetix_onboarding_table.php'           => database_path('migrations/2026_01_01_000006_create_kinetix_onboarding_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000065_add_user_type_to_kinetix_onboarding_table.php' => database_path('migrations/2026_01_01_000065_add_user_type_to_kinetix_onboarding_table.php'),
            ], 'kinetix-onboarding-migrations');

            // Publish the optional Wizards module's completion migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000007_create_kinetix_wizard_completions_table.php'           => database_path('migrations/2026_01_01_000007_create_kinetix_wizard_completions_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000067_add_user_type_to_kinetix_wizard_completions_table.php' => database_path('migrations/2026_01_01_000067_add_user_type_to_kinetix_wizard_completions_table.php'),
            ], 'kinetix-wizards-migrations');

            // Publish the optional Accessibility module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000008_create_kinetix_accessibility_table.php'           => database_path('migrations/2026_01_01_000008_create_kinetix_accessibility_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000062_add_user_type_to_kinetix_accessibility_table.php' => database_path('migrations/2026_01_01_000062_add_user_type_to_kinetix_accessibility_table.php'),
            ], 'kinetix-accessibility-migrations');

            // Publish the optional Connected Accounts module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000009_create_kinetix_connected_accounts_table.php'           => database_path('migrations/2026_01_01_000009_create_kinetix_connected_accounts_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000069_add_user_type_to_kinetix_connected_accounts_table.php' => database_path('migrations/2026_01_01_000069_add_user_type_to_kinetix_connected_accounts_table.php'),
            ], 'kinetix-connected-accounts-migrations');

            // Publish the optional Comments module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000010_create_kinetix_comments_table.php' => database_path('migrations/2026_01_01_000010_create_kinetix_comments_table.php'),
            ], 'kinetix-comments-migrations');

            // Publish the optional Tags module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000011_create_kinetix_tags_table.php' => database_path('migrations/2026_01_01_000011_create_kinetix_tags_table.php'),
            ], 'kinetix-tags-migrations');

            // Publish the optional Notification Preferences module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000012_create_kinetix_notification_preferences_table.php'                 => database_path('migrations/2026_01_01_000012_create_kinetix_notification_preferences_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000039_add_notifiable_type_to_kinetix_notification_preferences_table.php' => database_path('migrations/2026_01_01_000039_add_notifiable_type_to_kinetix_notification_preferences_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000040_scope_kinetix_notification_preferences_unique_to_type.php'         => database_path('migrations/2026_01_01_000040_scope_kinetix_notification_preferences_unique_to_type.php'),
            ], 'kinetix-notification-preferences-migrations');

            // Publish the optional Notification Routing module's migrations.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000054_create_kinetix_notification_groups_tables.php' => database_path('migrations/2026_01_01_000054_create_kinetix_notification_groups_tables.php'),
                __DIR__.'/../database/migrations/2026_01_01_000055_create_kinetix_notification_routes_table.php'  => database_path('migrations/2026_01_01_000055_create_kinetix_notification_routes_table.php'),
            ], 'kinetix-notification-routing-migrations');

            // Publish the optional Saved Views module's migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000013_create_kinetix_saved_views_table.php'           => database_path('migrations/2026_01_01_000013_create_kinetix_saved_views_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000068_add_user_type_to_kinetix_saved_views_table.php' => database_path('migrations/2026_01_01_000068_add_user_type_to_kinetix_saved_views_table.php'),
            ], 'kinetix-saved-views-migrations');

            // Publish the optional Announcements module's migrations (the table,
            // plus the tenant column — separate file so apps that already
            // migrated pick it up on the next publish).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000014_create_kinetix_announcements_table.php'                 => database_path('migrations/2026_01_01_000014_create_kinetix_announcements_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000025_add_team_id_to_kinetix_announcements_table.php'         => database_path('migrations/2026_01_01_000025_add_team_id_to_kinetix_announcements_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000028_add_team_id_to_kinetix_announcement_views_table.php'    => database_path('migrations/2026_01_01_000028_add_team_id_to_kinetix_announcement_views_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000029_create_kinetix_announcement_dismissals_table.php'       => database_path('migrations/2026_01_01_000029_create_kinetix_announcement_dismissals_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000030_add_feed_index_to_kinetix_announcements_table.php'      => database_path('migrations/2026_01_01_000030_add_feed_index_to_kinetix_announcements_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000031_add_expires_at_to_kinetix_announcements_table.php'      => database_path('migrations/2026_01_01_000031_add_expires_at_to_kinetix_announcements_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000037_add_display_fields_to_kinetix_announcements_table.php'  => database_path('migrations/2026_01_01_000037_add_display_fields_to_kinetix_announcements_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000063_add_user_type_to_kinetix_announcement_reads_tables.php' => database_path('migrations/2026_01_01_000063_add_user_type_to_kinetix_announcement_reads_tables.php'),
            ], 'kinetix-announcements-migrations');

            // Publish the optional Dismissals module's migration (alerts closed
            // for good, on every device).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000036_create_kinetix_dismissals_table.php'           => database_path('migrations/2026_01_01_000036_create_kinetix_dismissals_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000066_add_user_type_to_kinetix_dismissals_table.php' => database_path('migrations/2026_01_01_000066_add_user_type_to_kinetix_dismissals_table.php'),
            ], 'kinetix-dismissals-migrations');

            // Publish the optional locale column migration (language switcher).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000015_add_locale_to_users_table.php' => database_path('migrations/2026_01_01_000015_add_locale_to_users_table.php'),
            ], 'kinetix-locale-migrations');

            // Publish the optional Mail Templates module's migrations (the table,
            // plus the tenant column + per-team key uniqueness).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000016_create_kinetix_mail_templates_table.php'         => database_path('migrations/2026_01_01_000016_create_kinetix_mail_templates_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000024_add_team_id_to_kinetix_mail_templates_table.php' => database_path('migrations/2026_01_01_000024_add_team_id_to_kinetix_mail_templates_table.php'),
            ], 'kinetix-mail-templates-migrations');

            // Publish the hybrid teams migration for spatie's permission tables
            // (nullable team key outside the PK → global + team-scoped roles).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000017_add_kinetix_team_fields_to_permission_tables.php' => database_path('migrations/2026_01_01_000017_add_kinetix_team_fields_to_permission_tables.php'),
            ], 'kinetix-permission-team-migrations');

            // Publish the optional API request logs migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000018_create_kinetix_api_logs_table.php'                    => database_path('migrations/2026_01_01_000018_create_kinetix_api_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000026_add_team_id_to_kinetix_api_logs_table.php'            => database_path('migrations/2026_01_01_000026_add_team_id_to_kinetix_api_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000046_add_team_created_index_to_kinetix_api_logs_table.php' => database_path('migrations/2026_01_01_000046_add_team_created_index_to_kinetix_api_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000057_add_user_agent_to_kinetix_api_logs_table.php'         => database_path('migrations/2026_01_01_000057_add_user_agent_to_kinetix_api_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000059_add_request_details_to_kinetix_api_logs_table.php'    => database_path('migrations/2026_01_01_000059_add_request_details_to_kinetix_api_logs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000060_cover_metrics_in_kinetix_api_logs_index.php'          => database_path('migrations/2026_01_01_000060_cover_metrics_in_kinetix_api_logs_index.php'),
            ], 'kinetix-api-logs-migrations');

            // Publish the optional PDF Templates settings migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000019_create_kinetix_pdf_templates_table.php' => database_path('migrations/2026_01_01_000019_create_kinetix_pdf_templates_table.php'),
            ], 'kinetix-pdf-migrations');

            // Publish the optional Reports Center module's migrations.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000020_create_kinetix_report_schedules_table.php'               => database_path('migrations/2026_01_01_000020_create_kinetix_report_schedules_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000021_create_kinetix_report_runs_table.php'                    => database_path('migrations/2026_01_01_000021_create_kinetix_report_runs_table.php'),
                __DIR__.'/../database/migrations/2026_01_01_000048_add_team_created_index_to_kinetix_report_runs_table.php' => database_path('migrations/2026_01_01_000048_add_team_created_index_to_kinetix_report_runs_table.php'),
            ], 'kinetix-reports-center-migrations');

            // Publish the optional export history migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000056_create_kinetix_export_runs_table.php' => database_path('migrations/2026_01_01_000056_create_kinetix_export_runs_table.php'),
            ], 'kinetix-exports-migrations');

            // Optional: an index for the bell's query on the app's own
            // `notifications` table (`kinetix:doctor` says when it's missing).
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000050_add_kinetix_feed_index_to_notifications_table.php' => database_path('migrations/2026_01_01_000050_add_kinetix_feed_index_to_notifications_table.php'),
            ], 'kinetix-notifications-migrations');

            // Publish the optional Confidential (local key manager) migration.
            $this->publishes([
                __DIR__.'/../database/migrations/2026_01_01_000022_create_kinetix_confidential_keys_table.php' => database_path('migrations/2026_01_01_000022_create_kinetix_confidential_keys_table.php'),
            ], 'kinetix-confidential-migrations');

            // Publish public assets (sounds, etc.)
            $this->publishes([
                __DIR__.'/../public' => public_path('vendor/kinetix'),
            ], 'kinetix-assets');

            // Publish the per-module agent skills so coding agents working in
            // the HOST app get Kinetix's own guidance (they only load from the
            // project's skills directory, never from vendor/).
            $this->publishes([
                __DIR__.'/../resources/boost/skills' => base_path(
                    (string) config('kinetix.skills_path', '.claude/skills')
                ),
            ], 'kinetix-skills');
        }

        // Register endpoints for database notifications actions
        $this->routes($this->registerNotificationRoutes(...));

        // Closing a session alert (KinetixFlash::alert()->untilDismissed())
        $this->routes($this->registerFlashRoutes(...));

        // Alerts closed for good, on every device (optional module)
        $this->registerDismissals();

        // Register endpoints for table inline edits
        $this->routes($this->registerTableRoutes(...));

        // Register endpoints for the import preview & dispatch flow
        $this->routes($this->registerImportRoutes(...));

        // Register the export download endpoint
        $this->routes($this->registerExportRoutes(...));

        // The team switcher's search, for users in more teams than it lists
        $this->routes($this->registerTeamSwitcherRoutes(...));

        // Someone signed in who belongs to no team: the middleware and its page
        $this->app['router']->aliasMiddleware('kinetix.team-required', EnsureUserHasTeam::class);
        $this->routes($this->registerNoTeamRoutes(...));

        // Register the file-upload endpoints used by the FileUpload field
        $this->routes($this->registerUploadRoutes(...));

        // Drop request-scoped memos at the start of every request / queued job
        $this->registerStateReset();

        // Register the optional Billing module (middleware alias + opt-in routes)
        $this->registerBilling();

        // Register the optional Permissions module (super-admin gate + team middleware)
        $this->registerPermissions();

        // Register the optional Membership module (admin provisioning + activation)
        $this->registerMembership();

        // Register the optional Credentials module (password lifecycle)
        $this->registerCredentials();

        // Register the optional Settings module (database-backed settings pages)
        $this->registerSettings();

        // Register the optional Activity module (audit trail + event spine)
        $this->registerActivity();

        // Register the optional Impersonation module (log in as user)
        $this->registerImpersonation();

        // Register the optional Feature Flags module (pennant bridge / native)
        $this->registerFeatures();

        // Register the optional Entitlements module (composed gating)
        $this->registerEntitlements();

        // Register the optional Spotlight module (Cmd+K command palette)
        $this->registerSpotlight();

        // Register the optional Webhooks module (outbound event delivery)
        $this->registerWebhooks();

        // Register the optional Channels module (WhatsApp / Telegram lines)
        $this->registerChannels();

        // Register the optional Inbox module (conversations on those lines)
        $this->registerInbox();

        // Register the optional Flows module (bots in those conversations)
        $this->registerFlows();

        // Register the optional API request logs module (middleware + viewer feed)
        $this->registerApiLogs();

        $this->registerTokens();
        $this->registerDevelopers();

        // Register the optional Onboarding module (first-run checklist)
        $this->registerOnboarding();
        $this->registerTours();

        // Register the optional Wizards module (gating middleware + completion)
        $this->registerWizards();

        // Register the optional GDPR module (export my data + account deletion)
        $this->registerGdpr();

        // Register the optional Accessibility module (per-user a11y preferences)
        $this->registerAccessibility();

        // Register the optional Connected Accounts module (social auth + linking)
        $this->registerConnectedAccounts();

        // Register the optional Browser Sessions module (device management)
        $this->registerSessions();

        // Register the optional Comments module (polymorphic threaded comments)
        $this->registerComments();

        // Register the optional Tags module (polymorphic tagging)
        $this->registerTags();

        // Register the optional Notification Preferences module (opt-in matrix)
        $this->registerNotificationPreferences();

        // Register the optional Notification Routing module (who gets which type)
        $this->registerNotificationRouting();

        // Register the optional Saved Views module (per-user table presets)
        $this->registerSavedViews();

        // Register the optional Announcements module ("what's new" feed)
        $this->registerAnnouncements();
        $this->registerHelp();
        $this->registerDocs();

        // Register the optional Locale module (language switcher)
        $this->registerLocale();

        // Register the optional Presence module (online indicators)
        $this->registerPresence();

        // Register the optional Queue metrics module (Horizon widget)
        $this->registerQueue();

        // Register the optional Mail Templates module (editable email templates)
        $this->registerMailTemplates();

        // Register the optional PDF Templates module (configurable documents)
        $this->registerPdfTemplates();

        // Register the optional Health metrics module (status widget)
        $this->registerHealth();

        // Register the optional Reports Center module (queued, tracked reports)
        $this->registerReportsCenter();

        // Register the optional export history
        $this->registerExportHistory();

        // Put the modules' maintenance commands on the app's scheduler
        $this->scheduleTasks();

        // Register the optional Confidential Fields module (encrypted, masked attributes)
        $this->registerConfidential();

        // The consent bar writes its cookie in the browser, unencrypted: the
        // server reads it as is (CookieConsent::allows()).
        if (config('kinetix.cookie_consent.enabled', false)) {
            EncryptCookies::except(CookieConsent::cookieName());
        }

        // Share notifications and active config with Inertia: now, and again
        // on every web request, so a process that flushes Inertia's shared
        // data between requests still serves them (see ShareKinetixProps).
        if (class_exists(Inertia::class)) {
            $this->shareInertiaData();

            // On the kernel: it syncs its groups onto the router per request,
            // dropping anything pushed onto the router's copy.
            $this->callAfterResolving(HttpKernel::class, static function (HttpKernel $kernel): void {
                if ($kernel instanceof FoundationHttpKernel) {
                    $kernel->appendMiddlewareToGroup('web', ShareKinetixProps::class);
                }
            });
        }
    }

    /**
     * Wire the optional Permissions module. Enforcement still flows through
     * Laravel's Gate (Kinetix actions already use it); this only adds the
     * super-admin bypass and the spatie team-id bridge.
     */
    protected function registerPermissions(): void
    {
        // The team-id bridge middleware is always aliased; it no-ops unless
        // `kinetix.permissions.teams` is on and spatie is installed.
        if (class_exists(PermissionRegistrar::class)) {
            $this->app['router']->aliasMiddleware(
                'kinetix.permissions.team',
                SetPermissionsTeam::class,
            );
        }

        if (! config('kinetix.permissions.enabled', false)) {
            return;
        }

        // Surface the classic silent misconfiguration: Kinetix team scoping on
        // but spatie's own `permission.teams` off — the middleware would set a
        // team id that every hasRole()/can() call silently ignores.
        if (KinetixTeams::enabledFor('permissions')
            && class_exists(PermissionRegistrar::class)
            && ! config('permission.teams', false)) {
            BootWarnings::warn('permissions.teams',
                'Kinetix: `kinetix.permissions.teams` is true but spatie\'s `permission.teams` is false — '
                .'roles/permissions will NOT be team-scoped. Set `\'teams\' => true` in config/permission.php '
                .'and make the tables teams-ready (vendor:publish --tag=kinetix-permission-team-migrations).'
            );
        }

        // The built-in feature that guards the role-management endpoints/UI.
        app(PermissionRegistry::class)->feature('roles')->label('kinetix.permission_feature_roles')->ability('manage', 'kinetix.permission_ability_manage_roles');

        // A super-admin role bypasses every gate check (see Permissions\SuperAdmin,
        // shared with the Inertia prop and the role-management controller).
        if (SuperAdmin::role() !== '') {
            Gate::before(fn ($user): ?bool => SuperAdmin::check($user) ? true : null);
        }

        // "The team owner can do everything" — opt-in, because ownership lives
        // in the host's team schema rather than in a role (see TeamOwner). The
        // `kinetix_permissions` Inertia prop applies the same scope predicate,
        // so the SPA stays in sync with the server.
        //
        // Scoped to the REGISTERED permission keys on purpose: a blanket
        // `return true` would also short-circuit model policies, letting the
        // owner of one team pass `update`/`delete` checks on another team's
        // records. Policies keep running; only the feature abilities in the
        // configured `only`/`except` scope are granted, and never a platform
        // ability (`users.impersonate`), which crosses the tenant boundary.
        // The scope is checked first, so a policy or unregistered ability never
        // triggers team resolution.
        if (TeamOwner::enabled()) {
            Gate::before(static function ($user, string $ability): ?bool {
                if (! TeamOwner::grants($ability)) {
                    return null;
                }

                return TeamOwner::check($user) ? true : null;
            });
        }

        $this->routes($this->registerPermissionRoutes(...));
    }

    /**
     * Register the role-management endpoints (teams-aware prefix, team middleware,
     * gated by `roles.manage`). Only when the feature is enabled and spatie is present.
     */
    protected function registerPermissionRoutes(): void
    {
        if (! class_exists(PermissionRegistrar::class)) {
            return;
        }

        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('permissions');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/permissions")
            ->group(function () {
                Route::get('features', [PermissionController::class, 'features'])
                    ->name('kinetix.permissions.features');
                Route::get('roles', [PermissionController::class, 'roles'])
                    ->name('kinetix.permissions.roles');
                Route::post('roles', [PermissionController::class, 'store'])
                    ->name('kinetix.permissions.roles.store');
                Route::put('roles/{role}', [PermissionController::class, 'update'])
                    ->name('kinetix.permissions.roles.update');
                Route::delete('roles/{role}', [PermissionController::class, 'destroy'])
                    ->name('kinetix.permissions.roles.destroy');
            });
    }

    /**
     * Wire the optional Membership module: an admin-provisioned alternative to
     * self-serve team invitations. Registers the `members.*` abilities (so they
     * appear in the permission matrix / sync) and the management + activation
     * routes. Authorization flows through the Gate exactly like `roles.manage`.
     */
    /**
     * Wire the optional Credentials module: the password policy's model
     * observer, the `kinetix.password` middleware alias and the change-password
     * screen.
     *
     * The middleware is aliased but NOT applied — Kinetix owns none of the
     * host's route groups. Append it yourself (see docs/credentials.md); a
     * policy configured without it enforces nothing, which `kinetix:doctor`
     * reports.
     */
    protected function registerCredentials(): void
    {
        $this->app['router']->aliasMiddleware('kinetix.password', EnsurePasswordIsCurrent::class);

        if (! config('kinetix.credentials.enabled', false)) {
            return;
        }

        // The policy's bookkeeping hangs off each authenticatable model's own
        // events, so it holds whatever changes a password — Fortify, a reset, a
        // seeder — for the default user model AND every credential profile's.
        foreach ($this->credentialModels() as $model) {
            if (class_exists($model) && method_exists($model, 'observe')) {
                $model::observe(PasswordObserver::class);
            }
        }

        $this->routes($this->registerCredentialsRoutes(...));
    }

    /**
     * The default user model plus every credential profile's model.
     *
     * @return list<string>
     */
    protected function credentialModels(): array
    {
        $models = [
            (string) config('kinetix.credentials.user_model')
                ?: (string) config('kinetix.membership.user_model', 'App\\Models\\User'),
        ];

        foreach ((array) config('kinetix.credentials.profiles', []) as $profile) {
            if (is_array($profile) && is_string($profile['user_model'] ?? null)) {
                $models[] = $profile['user_model'];
            }
        }

        return array_values(array_unique(array_filter($models)));
    }

    /**
     * The change-password screen. Deliberately NOT team-prefixed: a user who
     * must replace their password has to reach it from anywhere, including
     * before any team context is resolved.
     */
    protected function registerCredentialsRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('credentials', teamRouted: false);

        // Changing the password while impersonating would take the account
        // over: reads only.
        $middleware = [...$middleware, 'kinetix.impersonation.protect:writes'];

        Route::middleware($middleware)
            ->prefix("{$prefix}/password")
            ->group(function () {
                Route::get('/', [PasswordController::class, 'show'])
                    ->name('kinetix.password.change.show');
                Route::post('/', [PasswordController::class, 'update'])
                    ->middleware(KinetixThrottle::middleware('kinetix-password'))
                    ->name('kinetix.password.change');
            });

        // A credential profile that names its guard gets the same screen
        // behind THAT guard, so its users are authenticated as themselves.
        foreach ((array) config('kinetix.credentials.profiles', []) as $profile => $settings) {
            $guard = is_array($settings) ? ($settings['guard'] ?? null) : null;

            if (! is_string($profile) || ! is_string($guard) || $guard === '') {
                continue;
            }

            Route::middleware($this->withAuthGuard((array) $middleware, $guard))
                ->prefix("{$prefix}/password/{$profile}")
                ->group(function () use ($profile) {
                    Route::get('/', [PasswordController::class, 'show'])
                        ->name("kinetix.password.{$profile}.change.show");
                    Route::post('/', [PasswordController::class, 'update'])
                        ->middleware(KinetixThrottle::middleware('kinetix-password'))
                        ->name("kinetix.password.{$profile}.change");
                });
        }
    }

    /**
     * The configured middleware with its `auth` entry pointed at `$guard`
     * (appended when there is none).
     *
     * @param  array<int, mixed> $middleware
     * @return array<int, mixed>
     */
    protected function withAuthGuard(array $middleware, string $guard): array
    {
        $found = false;

        $middleware = array_map(static function (mixed $entry) use ($guard, &$found): mixed {
            if (is_string($entry) && ($entry === 'auth' || str_starts_with($entry, 'auth:'))) {
                $found = true;

                return "auth:{$guard}";
            }

            return $entry;
        }, $middleware);

        return $found ? $middleware : [...$middleware, "auth:{$guard}"];
    }

    protected function registerMembership(): void
    {
        if (! config('kinetix.membership.enabled', false)) {
            return;
        }

        // Surface the silent failure mode of a teams app: Kinetix assigns the
        // role but never touches the host's team pivot, so without this callback
        // an activated member belongs to no team and lands nowhere.
        if (KinetixTeams::enabledFor('membership')
            && ConfigCallback::resolve(config('kinetix.membership.attach_member')) === null) {
            BootWarnings::warn('membership.attach_member',
                'Kinetix: membership team scoping is on but `kinetix.membership.attach_member` is null — '
                .'activated members will NOT be linked to any team. Point it at a callback that writes your '
                .'team pivot: fn ($user, $provision) => Team::find($provision->team_id)?->users()->attach($user->id).'
            );
        }

        // `direct` hands out temporary passwords, and the forced first-login
        // change that makes them safe lives in the Credentials module.
        if (config('kinetix.membership.provisioning') === 'direct'
            && ! config('kinetix.credentials.enabled', false)) {
            BootWarnings::warn('membership.direct_without_credentials',
                'Kinetix: `membership.provisioning` is "direct" but `credentials.enabled` is false — '
                .'temporary passwords are issued without a forced first-login change, so they never expire '
                .'and the member can keep using the one an admin chose.'
            );
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('members'), 'membership')
            ->label('kinetix.permission_feature_members')
            ->abilities([
                'viewAny'   => 'kinetix.permission_ability_view_members',
                'provision' => 'kinetix.permission_ability_provision_members',
                'update'    => 'kinetix.permission_ability_update_members',
                'revoke'    => 'kinetix.permission_ability_revoke_members',
                // Seeing a credential that lets you become someone else is a
                // bigger privilege than adding them to the directory.
                'credentials' => 'kinetix.permission_ability_member_credentials',
            ]);

        $this->routes($this->registerMembershipRoutes(...));
    }

    /**
     * Register the membership management endpoints (teams-aware prefix, gated by
     * `members.*`) and the public, signed activation endpoints (no auth).
     */
    protected function registerMembershipRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('membership');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/members")
            ->group(function () {
                Route::get('/', [MembershipController::class, 'index'])
                    ->name('kinetix.members.index');
                Route::post('/', [MembershipController::class, 'store'])
                    ->middleware(KinetixThrottle::middleware('kinetix-member-invite'))
                    ->name('kinetix.members.store');
                Route::post('{provision}/resend', [MembershipController::class, 'resend'])
                    ->middleware(KinetixThrottle::middleware('kinetix-member-resend'))
                    ->name('kinetix.members.resend');
                // Issuing a member's temporary password while impersonating
                // would let the admin take that member over.
                Route::post('{provision}/credential', [MembershipController::class, 'credential'])
                    ->middleware('kinetix.impersonation.protect')
                    ->name('kinetix.members.credential');
                Route::get('{provision}/fields', [MembershipController::class, 'fields'])
                    ->name('kinetix.members.fields');
                Route::put('{provision}', [MembershipController::class, 'update'])
                    ->name('kinetix.members.update');
                Route::delete('{provision}', [MembershipController::class, 'destroy'])
                    ->name('kinetix.members.destroy');
            });

        // Public set-password flow. GET and POST share the same path so a single
        // temporary signed URL validates for both (the form posts back to itself).
        Route::middleware(['web', 'signed'])->group(function () {
            Route::get('members/activate/{provision}', [MembershipController::class, 'showActivation'])
                ->name('kinetix.membership.activate.show');
            Route::post('members/activate/{provision}', [MembershipController::class, 'activate'])
                ->name('kinetix.membership.activate');
        });
    }

    /**
     * Wire the optional Settings module: a database-backed, class-based settings
     * panel built on the Forms engine. Registers the `settings.manage` ability,
     * the host-declared pages, and the management routes.
     */
    protected function registerSettings(): void
    {
        if (! config('kinetix.settings.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('settings'), 'settings')
            ->label('kinetix.permission_feature_settings')
            ->ability('manage', 'kinetix.permission_ability_manage_settings');

        /** @var array<int, class-string<SettingsPage>> $pages */
        $pages = (array) config('kinetix.settings.pages', []);

        if ($pages !== []) {
            KinetixSettings::pages($pages);
        }

        $this->routes($this->registerSettingsRoutes(...));
    }

    /**
     * Register the settings endpoints (teams-aware prefix, gated by
     * `settings.manage`). `index`/`show` render the configured Inertia view;
     * `update` persists a page's form and returns JSON.
     */
    protected function registerSettingsRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('settings');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/settings")
            ->group(function () {
                Route::get('/', [SettingsController::class, 'index'])
                    ->name('kinetix.settings.index');
                Route::get('{page}', [SettingsController::class, 'show'])
                    ->name('kinetix.settings.show');
                Route::put('{page}', [SettingsController::class, 'update'])
                    ->name('kinetix.settings.update');
            });
    }

    /**
     * Wire the optional Activity module: a team-scoped audit trail and event
     * spine. Registers the `activity.view` ability and the read endpoint.
     */
    protected function registerActivity(): void
    {
        if (! config('kinetix.activity.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('activity'), 'activity')
            ->label('kinetix.permission_feature_activity')
            ->ability('view', 'kinetix.permission_ability_view_activity');

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('activity');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/activity")
                ->group(function () {
                    Route::get('/', [ActivityController::class, 'index'])
                        ->name('kinetix.activity.index');
                });
        });
    }

    /**
     * Wire the optional Impersonation module: the `users.impersonate` ability,
     * the `kinetix.impersonation.protect` middleware (deny sensitive routes while
     * impersonating), and the start/leave endpoints.
     */
    protected function registerImpersonation(): void
    {
        $this->app['router']->aliasMiddleware('kinetix.impersonation.protect', DenyWhileImpersonating::class);

        if (! config('kinetix.impersonation.enabled', false)) {
            return;
        }

        // Platform-level: impersonation resolves its target by global id, so a
        // team owner must never get it from the owner bypass.
        app(PermissionRegistry::class)->feature('users')
            ->label('kinetix.permission_feature_users')
            ->ability('impersonate', 'kinetix.permission_ability_impersonate')
            ->platform('impersonate');

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('impersonation');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/impersonate")
                ->group(function () {
                    // `leave` first so it isn't captured by the `{user}` parameter.
                    Route::delete('/', [ImpersonationController::class, 'leave'])
                        ->name('kinetix.impersonation.leave');
                    Route::post('{user}', [ImpersonationController::class, 'start'])
                        ->name('kinetix.impersonation.start');
                });
        });
    }

    /**
     * Wire the optional Feature Flags module: the `kinetix.feature` middleware
     * (always aliased) and, when enabled, the shared flag map for the frontend.
     */
    protected function registerFeatures(): void
    {
        $this->app['router']->aliasMiddleware('kinetix.feature', EnsureFeature::class);
    }

    /**
     * Wire the optional Entitlements module: the `kinetix.entitled` middleware
     * (always aliased, like `kinetix.feature` — declaring entitlements is
     * enough to use it) and, when enabled, the resolved verdict map for the
     * frontend.
     */
    protected function registerEntitlements(): void
    {
        $this->app['router']->aliasMiddleware('kinetix.entitled', EnsureEntitled::class);
    }

    /**
     * Wire the optional Product Tours module: the seen/reset endpoints exist
     * only for the `database` driver (the `local` driver never calls home) —
     * tour DECLARATIONS need no routes, they travel on the `kinetix_tours`
     * Inertia share.
     */
    protected function registerTours(): void
    {
        if (! config('kinetix.tours.enabled', false)) {
            return;
        }

        if (config('kinetix.tours.driver', 'local') !== 'database') {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('tours');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/tours")
                ->group(function () {
                    Route::post('{tour}/seen', [TourController::class, 'seen'])
                        ->where('tour', '[\w\-.]+')
                        ->name('kinetix.tours.seen');

                    Route::delete('{tour}/seen', [TourController::class, 'reset'])
                        ->where('tour', '[\w\-.]+')
                        ->name('kinetix.tours.reset');
                });
        });
    }

    /**
     * Wire the optional Help Center module: JSON endpoints for the article
     * list, rendered articles, search and screenshot streaming (team-aware),
     * plus the Spotlight source when both modules are on.
     */
    protected function registerHelp(): void
    {
        if (! config('kinetix.help.enabled', false)) {
            return;
        }

        // Singleton so the per-request, per-locale article index is built once
        // and shared by the JSON endpoints and the Spotlight source.
        $this->app->singleton(HelpManager::class);

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('help');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/help")
                ->group(function () {
                    Route::get('/', [HelpController::class, 'index'])
                        ->name('kinetix.help.index');

                    Route::get('search', [HelpController::class, 'search'])
                        ->middleware([KinetixThrottle::middleware('kinetix-search'), KinetixLookupSlots::ALIAS])
                        ->name('kinetix.help.search');

                    Route::get('article/{slug}', [HelpController::class, 'show'])
                        ->where('slug', '[\w\-.]+')
                        ->name('kinetix.help.show');

                    Route::get('screenshots/{file}', [HelpController::class, 'screenshot'])
                        ->where('file', '[\w\-.]+')
                        ->name('kinetix.help.screenshot');
                });
        });

        // Help articles in the global command palette (permission-filtered).
        if (config('kinetix.spotlight.enabled', false)) {
            $this->callAfterResolving(
                SpotlightRegistry::class,
                static fn (SpotlightRegistry $registry) => $registry->register([
                    app(HelpSpotlightSource::class),
                ]),
            );
        }
    }

    /**
     * Wire the optional Docs module: public (or `docs.routes.middleware`)
     * pages rendered from the markdown in `docs.path`. Not team-scoped: the
     * docs are the same for every reader.
     */
    protected function registerDocs(): void
    {
        $this->app->scoped(DocsManager::class);
        $this->app->scoped(ReferenceExports::class);
        $this->app->scoped(ApiReferences::class, static fn (): ApiReferences => new ApiReferences(
            app(ScrambleSource::class),
            static fn () => config('kinetix.docs.cache.enabled', true) ? Cache::store(config('kinetix.docs.cache.store') ?: null) : null,
        ));

        if (! config('kinetix.docs.enabled', false) || ! config('kinetix.docs.routes.enabled', true)) {
            return;
        }

        if (config('kinetix.docs.reference.console', false) || array_filter(array_column(array_filter((array) config('kinetix.docs.openapi', []), 'is_array'), 'console'))) {
            $this->callAfterResolving(HttpKernel::class, static function (mixed $kernel): void {
                if ($kernel instanceof FoundationHttpKernel && isset($kernel->getMiddlewareGroups()['api'])) {
                    $kernel->prependMiddlewareToGroup('api', ServeConsoleRequest::class);
                }
            });
        }

        $this->routes(function (): void {
            $routes = Route::middleware((array) config('kinetix.docs.routes.middleware', ['web']))
                ->prefix(trim((string) config('kinetix.docs.routes.prefix', 'docs'), '/'))
                ->name((string) config('kinetix.docs.routes.name', 'docs.'));

            $domain = config('kinetix.docs.routes.domain');

            if (is_string($domain) && $domain !== '') {
                $routes->domain($domain);
            }

            $routes->group(function (): void {
                Route::get('/', [DocsController::class, 'index'])->name('index');
                Route::get('search.json', [DocsController::class, 'search'])->name('search');
                Route::get('{section}', [DocsController::class, 'section'])
                    ->where('section', '[\w\-]+')
                    ->name('section');
                Route::get('{section}/{format}.json', [DocsController::class, 'download'])
                    ->where(['section' => '[\w\-]+', 'format' => implode('|', ReferenceExports::FORMATS)])
                    ->name('download');
                Route::get('{section}/{page}/requests.json', [DocsController::class, 'requests'])
                    ->where(['section' => '[\w\-]+', 'page' => '[\w\-.]+'])
                    ->name('requests');
                Route::get('{section}/{page}', [DocsController::class, 'show'])
                    ->where(['section' => '[\w\-]+', 'page' => '[\w\-.]+'])
                    ->name('show');
            });
        });
    }

    /**
     * Wire the optional Spotlight module: the search endpoint (team-aware).
     */
    protected function registerSpotlight(): void
    {
        if (! config('kinetix.spotlight.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('spotlight');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            // One request fans out to every authorized source, so a held-down key
            // is an unbounded multiplier on database load — and the endpoint is
            // reachable by any authenticated user.
            $middleware[] = KinetixThrottle::middleware('kinetix-spotlight');

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/spotlight")
                ->group(function () {
                    Route::get('/', [SpotlightController::class, 'search'])
                        ->name('kinetix.spotlight.search');
                });
        });
    }

    /**
     * Wire the optional Webhooks module: the `webhooks.manage` ability and the
     * customer-facing management endpoints (team-aware).
     */
    protected function registerWebhooks(): void
    {
        if (! config('kinetix.webhooks.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('webhooks'), 'webhooks')
            ->label('kinetix.permission_feature_webhooks')
            ->ability('manage', 'kinetix.permission_ability_manage_webhooks');

        // When delivering through spatie/laravel-webhook-server, bridge its
        // per-attempt events into the Kinetix delivery log.
        if (app(WebhookDispatcher::class)->usesWebhookServer()) {
            $this->app['events']->listen([
                WebhookCallSucceededEvent::class,
                WebhookCallFailedEvent::class,
            ], LogSpatieWebhookCall::class);
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('webhooks');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            // Sending a test or a redelivery fires a request on demand: throttled.
            $throttle = KinetixThrottle::middleware('kinetix-webhook-test');

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/webhooks")
                ->group(function () use ($throttle) {
                    Route::get('/', [WebhookController::class, 'index'])->name('kinetix.webhooks.index');
                    Route::post('/', [WebhookController::class, 'store'])->name('kinetix.webhooks.store');
                    Route::put('{endpoint}', [WebhookController::class, 'update'])->name('kinetix.webhooks.update');
                    Route::delete('{endpoint}', [WebhookController::class, 'destroy'])->name('kinetix.webhooks.destroy');
                    Route::post('{endpoint}/rotate', [WebhookController::class, 'rotate'])->name('kinetix.webhooks.rotate');
                    Route::post('{endpoint}/test', [WebhookController::class, 'test'])->middleware($throttle)->name('kinetix.webhooks.test');
                    Route::get('logs', [WebhookController::class, 'allLogs'])->name('kinetix.webhooks.all-logs');
                    Route::get('logs/metrics', [WebhookController::class, 'metrics'])->name('kinetix.webhooks.metrics');
                    Route::get('logs/{log}', [WebhookController::class, 'showLog'])->where('log', LogFilters::ID)->name('kinetix.webhooks.show-log');
                    Route::get('logs/{log}/attempts', [WebhookController::class, 'attempts'])->where('log', LogFilters::ID)->name('kinetix.webhooks.attempts');
                    Route::get('{endpoint}/logs', [WebhookController::class, 'logs'])->name('kinetix.webhooks.logs');
                    Route::post('logs/{log}/redeliver', [WebhookController::class, 'redeliver'])->where('log', LogFilters::ID)->middleware($throttle)->name('kinetix.webhooks.redeliver');
                });
        });
    }

    /**
     * Wire the optional Channels module: the `channels.manage` ability, the
     * team's line endpoints, the providers' webhook endpoint (outside the web
     * middleware: each line authenticates its provider by its own secret) and,
     * when broadcasting is on, the private channel lines update on.
     */
    protected function registerChannels(): void
    {
        if (! config('kinetix.channels.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('channels'), 'channels')
            ->label('kinetix.permission_feature_channels')
            ->ability('manage', 'kinetix.permission_ability_manage_channels');

        $this->routes(function (): void {
            $base       = config('kinetix.route_prefix', '_kinetix');
            $prefix     = $base;
            $middleware = $this->moduleMiddleware('channels');

            Route::middleware((array) config('kinetix.channels.webhook_middleware', []))
                ->post("{$base}/channels/webhook/{channel}", ChannelWebhookController::class)
                ->name('kinetix.channels.webhook');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/channels")
                ->group(function () {
                    Route::get('/', [ChannelController::class, 'index'])->name('kinetix.channels.index');
                    Route::post('/', [ChannelController::class, 'store'])->name('kinetix.channels.store');

                    if (ChannelWebhookLog::enabled()) {
                        Route::get('webhook-logs', [ChannelWebhookLogController::class, 'index'])->name('kinetix.channels.webhook-logs');
                        Route::get('webhook-logs/metrics', [ChannelWebhookLogController::class, 'metrics'])->name('kinetix.channels.webhook-logs.metrics');
                        Route::get('webhook-logs/{log}', [ChannelWebhookLogController::class, 'show'])->where('log', LogFilters::ID)->name('kinetix.channels.webhook-logs.show');
                    }

                    Route::put('{channel}', [ChannelController::class, 'update'])->name('kinetix.channels.update');
                    Route::delete('{channel}', [ChannelController::class, 'destroy'])->name('kinetix.channels.destroy');
                    Route::post('{channel}/link', [ChannelController::class, 'link'])->middleware(KinetixThrottle::middleware('kinetix-channels'))->name('kinetix.channels.link');
                    Route::get('{channel}/status', [ChannelController::class, 'status'])->name('kinetix.channels.status');
                    Route::post('{channel}/disconnect', [ChannelController::class, 'disconnect'])->name('kinetix.channels.disconnect');
                    Route::post('{channel}/restart', [ChannelController::class, 'restart'])->name('kinetix.channels.restart');
                    Route::post('{channel}/test', [ChannelController::class, 'test'])->middleware(KinetixThrottle::middleware('kinetix-channels'))->name('kinetix.channels.test');
                });
        });

        if (config('kinetix.channels.broadcast', false) && class_exists(Broadcast::class)) {
            $authorize = static fn (Model $user, int|string|null $team = null): bool => Gate::forUser($user)->allows('channels.manage')
                && ($team === null || KinetixTeams::userBelongsTo($user, $team));

            Broadcast::channel('kinetix.channels', static fn (Model $user): bool => $authorize($user));
            Broadcast::channel('kinetix.channels.{team}', $authorize);
        }
    }

    /**
     * Wire the optional Inbox module (on top of Channels): the
     * `conversations.view` / `conversations.view_all` abilities, recording
     * what reaches the lines and their delivery receipts, the inbox and
     * line-agent endpoints, and — when broadcasting is on — each line's
     * private channel, authorized for whoever sees that line.
     */
    protected function registerInbox(): void
    {
        if (! config('kinetix.inbox.enabled', false) || ! config('kinetix.channels.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('conversations'), 'channels')
            ->label('kinetix.permission_feature_conversations')
            ->ability('view', 'kinetix.permission_ability_view_conversations')
            ->ability('view_all', 'kinetix.permission_ability_view_all_conversations')
            ->ability('quick_replies', 'kinetix.permission_ability_manage_quick_replies');

        $this->app['events']->listen(ChannelMessageReceived::class, [RecordInboxActivity::class, 'received']);
        $this->app['events']->listen(ChannelMessageSent::class, [RecordInboxActivity::class, 'sent']);
        $this->app['events']->listen(ChannelMessageDeleted::class, [RecordInboxActivity::class, 'deleted']);
        $this->app['events']->listen(ChannelMessageStatusUpdated::class, [RecordInboxActivity::class, 'statusUpdated']);

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('inbox');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/inbox")
                ->group(function () {
                    Route::get('/', [InboxController::class, 'index'])->name('kinetix.inbox.index');
                    // Before {conversation}: "replies" is not a conversation.
                    Route::get('replies', [QuickReplyController::class, 'index'])->name('kinetix.inbox.replies');
                    Route::post('replies', [QuickReplyController::class, 'store'])->name('kinetix.inbox.replies.store');
                    Route::put('replies/{reply}', [QuickReplyController::class, 'update'])->name('kinetix.inbox.replies.update');
                    Route::delete('replies/{reply}', [QuickReplyController::class, 'destroy'])->name('kinetix.inbox.replies.destroy');
                    Route::get('messages/{message}', [InboxController::class, 'message'])->name('kinetix.inbox.message');
                    Route::get('messages/{message}/media', [InboxController::class, 'media'])->name('kinetix.inbox.media');
                    Route::post('messages/{message}/retry', [InboxController::class, 'retry'])->name('kinetix.inbox.retry');
                    Route::get('{conversation}', [InboxController::class, 'show'])->name('kinetix.inbox.show');
                    Route::get('{conversation}/messages', [InboxController::class, 'messages'])->name('kinetix.inbox.messages');
                    Route::post('{conversation}/messages', [InboxController::class, 'send'])->name('kinetix.inbox.send');
                    Route::post('{conversation}/read', [InboxController::class, 'read'])->name('kinetix.inbox.read');
                    Route::get('{conversation}/assignees', [InboxController::class, 'assignees'])->name('kinetix.inbox.assignees');
                    Route::post('{conversation}/assign', [InboxController::class, 'assign'])->name('kinetix.inbox.assign');
                    Route::post('{conversation}/archive', [InboxController::class, 'archive'])->name('kinetix.inbox.archive');
                    Route::post('{conversation}/unarchive', [InboxController::class, 'unarchive'])->name('kinetix.inbox.unarchive');
                });

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/channels")
                ->group(function () {
                    Route::get('{channel}/agents', [ChannelAgentController::class, 'show'])->name('kinetix.channels.agents');
                    Route::put('{channel}/agents', [ChannelAgentController::class, 'update'])->name('kinetix.channels.agents.update');
                });
        });

        if (config('kinetix.channels.broadcast', false) && class_exists(Broadcast::class)) {
            Broadcast::channel('kinetix.inbox.{channel}', static function (Model $user, int|string $channel): bool {
                $line = Channel::query()->find($channel);

                return $line !== null
                    && Gate::forUser($user)->allows('conversations.view')
                    && ($line->team_id === null || KinetixTeams::userBelongsTo($user, $line->team_id))
                    && app(InboxManager::class)->seesChannel($user, $line);
            });
        }
    }

    /**
     * Wire the optional Flows module (on top of the Inbox): the `flows.manage`
     * ability, bots answering what reaches the lines (and stepping back when
     * a person answers), the flow editor's endpoints and the inbox's
     * start/stop.
     */
    protected function registerFlows(): void
    {
        if (! config('kinetix.flows.enabled', false) || ! config('kinetix.inbox.enabled', false) || ! config('kinetix.channels.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('flows'), 'channels')
            ->label('kinetix.permission_feature_flows')
            ->ability('manage', 'kinetix.permission_ability_manage_flows');

        $this->app['events']->listen(ConversationMessageCreated::class, static function (ConversationMessageCreated $event): void {
            app(FlowEngine::class)->onMessage($event->conversation, $event->message);
        });

        $this->app['events']->listen(ConversationReplied::class, static function (ConversationReplied $event): void {
            if (config('kinetix.flows.pause_on_reply', true)) {
                app(FlowEngine::class)->pause($event->conversation);
            }
        });

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('flows');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            // The simulator runs HTTP nodes for real (simulate_http): throttled.
            $throttle = KinetixThrottle::middleware('kinetix-flow-simulate');

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/flows")
                ->group(function () use ($throttle) {
                    Route::get('/', [FlowController::class, 'index'])->name('kinetix.flows.index');
                    Route::post('/', [FlowController::class, 'store'])->name('kinetix.flows.store');
                    Route::get('{flow}', [FlowController::class, 'show'])->name('kinetix.flows.show');
                    Route::put('{flow}', [FlowController::class, 'update'])->name('kinetix.flows.update');
                    Route::delete('{flow}', [FlowController::class, 'destroy'])->name('kinetix.flows.destroy');
                    Route::post('{flow}/publish', [FlowController::class, 'publish'])->name('kinetix.flows.publish');
                    Route::post('{flow}/activate', [FlowController::class, 'activate'])->name('kinetix.flows.activate');
                    Route::post('{flow}/deactivate', [FlowController::class, 'deactivate'])->name('kinetix.flows.deactivate');
                    Route::post('{flow}/duplicate', [FlowController::class, 'duplicate'])->name('kinetix.flows.duplicate');
                    Route::post('{flow}/simulate', [FlowController::class, 'simulate'])->middleware($throttle)->name('kinetix.flows.simulate');
                    Route::get('{flow}/stats', [FlowController::class, 'stats'])->name('kinetix.flows.stats');
                });

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/inbox")
                ->group(function () {
                    Route::get('{conversation}/flows', [FlowInboxController::class, 'index'])->name('kinetix.inbox.flows');
                    Route::post('{conversation}/flows/stop', [FlowInboxController::class, 'stop'])->name('kinetix.inbox.flows.stop');
                    Route::post('{conversation}/flows/{flow}', [FlowInboxController::class, 'start'])->name('kinetix.inbox.flows.start');
                });
        });
    }

    /**
     * Build the per-locale publish map for the `kinetix-translations` tag,
     * honoring the `kinetix.translations.locales` selection (string
     * "en,es" from env, or an array in the published config).
     *
     * @return array<string, string>
     */
    /**
     * Phiki when it's installed and `kinetix.markdown.highlight.enabled`;
     * otherwise code blocks render as plain, escaped code.
     */
    protected function defaultHighlighter(): ?CodeHighlighter
    {
        if (! config('kinetix.markdown.highlight.enabled', true) || ! PhikiHighlighter::available()) {
            return null;
        }

        $store = config('kinetix.markdown.highlight.cache_store');

        return new PhikiHighlighter(
            (array) config('kinetix.markdown.highlight.themes', ['light' => 'github-light', 'dark' => 'github-dark']),
            is_string($store) && $store !== '' ? $store : null,
        );
    }

    protected function translationPublishMap(): array
    {
        $shipped = array_map('basename', glob(__DIR__.'/../resources/lang/*', GLOB_ONLYDIR) ?: []);

        $selected = config('kinetix.translations.locales');

        if (is_string($selected)) {
            $selected = array_filter(array_map('trim', explode(',', $selected)));
        }

        $selected = array_intersect((array) $selected, $shipped);

        if ($selected === []) {
            $selected = $shipped;
        }

        $map = [];

        foreach ($selected as $locale) {
            $map[__DIR__."/../resources/lang/{$locale}"] = lang_path($locale);
        }

        return $map;
    }

    /**
     * Wire the optional PDF Templates module: registry + the configurator
     * endpoints (descriptor, settings, live preview, download), gated by
     * `viewKinetixPdf` (local-only unless the host defines the gate).
     */
    protected function registerPdfTemplates(): void
    {
        if (! config('kinetix.pdf.enabled', false)) {
            return;
        }

        ModuleAccess::define('viewKinetixPdf', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('pdf');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/pdf-templates")
                ->group(function (): void {
                    Route::get('/', [PdfTemplateController::class, 'index'])->name('kinetix.pdf-templates.index');
                    Route::get('{template}', [PdfTemplateController::class, 'show'])->name('kinetix.pdf-templates.show');
                    Route::patch('{template}', [PdfTemplateController::class, 'update'])->name('kinetix.pdf-templates.update');
                    Route::get('{template}/preview', [PdfTemplateController::class, 'preview'])->name('kinetix.pdf-templates.preview');
                    Route::get('{template}/download', [PdfTemplateController::class, 'download'])->name('kinetix.pdf-templates.download');
                });
        });
    }

    /**
     * The kernel middleware priority with the token's team pinned right after
     * authentication and before route-model binding, and the checks that read
     * the team (spatie team id, entitlements, spatie role/permission) after
     * binding and before `Authorize`. Idempotent.
     *
     * @param  array<int, string> $priority
     * @return array<int, string>
     */
    public static function prioritizeTeamMiddleware(array $priority): array
    {
        $followers = [
            SetPermissionsTeam::class,
            EnsureEntitled::class,
            RoleMiddleware::class,
            PermissionMiddleware::class,
            RoleOrPermissionMiddleware::class,
        ];

        $priority = array_values(array_diff($priority, [EnsureTokenTeam::class, ...$followers]));

        $bindings = array_search(SubstituteBindings::class, $priority, true);
        $auth     = array_search(AuthenticatesRequests::class, $priority, true);

        if ($bindings !== false) {
            array_splice($priority, $bindings, 0, [EnsureTokenTeam::class]);
            array_splice($priority, $bindings + 2, 0, $followers);
        } else {
            // No binding step in a custom kernel: the token's team right
            // after authentication; the readers just before `Authorize`
            // (or last), so they never jump ahead of throttling or the
            // session check.
            if ($auth !== false) {
                array_splice($priority, $auth + 1, 0, [EnsureTokenTeam::class]);
            } else {
                $priority[] = EnsureTokenTeam::class;
            }

            $authorize = array_search(Authorize::class, $priority, true);

            $authorize !== false
                ? array_splice($priority, $authorize, 0, $followers)
                : array_push($priority, ...$followers);
        }

        return $priority;
    }

    /**
     * Wire the optional API request logs module: a terminable middleware the
     * host attaches to its API group (`kinetix.api-log`) plus the read feed
     * behind the integration-logs viewer, gated by `viewKinetixApiLogs`
     * (local-only unless the host defines the gate).
     */
    protected function registerApiLogs(): void
    {
        // The alias is always available; the middleware no-ops while disabled.
        $this->app['router']->aliasMiddleware('kinetix.api-log', LogApiRequest::class);
        $this->app['router']->aliasMiddleware('kinetix.token-team', EnsureTokenTeam::class);

        // The token's team is pinned right after authentication and BEFORE
        // route-model binding: a scoped or team-aware binding must resolve
        // under it. The checks that READ the team follow the binding, in the
        // order a session request needs: the spatie team id first
        // (`kinetix.permissions.team`), then entitlements, then spatie's
        // role/permission middleware, all still after the token's team.
        $this->callAfterResolving(HttpKernel::class, static function (HttpKernel $kernel): void {
            if (! $kernel instanceof FoundationHttpKernel) {
                return;
            }

            $kernel->setMiddlewarePriority(self::prioritizeTeamMiddleware($kernel->getMiddlewarePriority()));
        });

        if (! config('kinetix.api_logs.enabled', false)) {
            return;
        }

        ModuleAccess::define('viewKinetixApiLogs', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('api_logs');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix($prefix)
                ->group(function (): void {
                    Route::get('api-logs', [ApiLogController::class, 'index'])->name('kinetix.api-logs.index');
                    Route::get('api-logs/metrics', [ApiLogController::class, 'metrics'])->name('kinetix.api-logs.metrics');
                    Route::get('api-logs/{log}', [ApiLogController::class, 'show'])->where('log', LogFilters::ID)->name('kinetix.api-logs.show');
                });
        });
    }

    /**
     * Wire the developers screen: one endpoint telling it which of its
     * sections (tokens, webhooks, the logs) the user may open. It exists while
     * any of their modules is on.
     */
    protected function registerDevelopers(): void
    {
        $modules = ['tokens', 'webhooks', 'api_logs'];

        if (! ChannelWebhookLog::enabled()
            && array_filter($modules, static fn (string $module): bool => (bool) config("kinetix.{$module}.enabled", false)) === []) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('developers');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix($prefix)
                ->group(function (): void {
                    Route::get('developers', [DevelopersController::class, 'index'])->name('kinetix.developers.index');
                });
        });
    }

    /**
     * Wire the optional Developer Tokens module: self-service personal access
     * token endpoints (each user manages only their own tokens). Requires the
     * User model to use Laravel\Sanctum\HasApiTokens.
     */
    protected function registerTokens(): void
    {
        if (! config('kinetix.tokens.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('tokens');

            // Only minting is gated (plan, permission): listing and revoking
            // stay open, so tokens can still be revoked after a downgrade.
            $create = array_values(array_filter(
                (array) config('kinetix.tokens.create_middleware', []),
                static fn (mixed $entry): bool => is_string($entry) && $entry !== '',
            ));

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            // An admin impersonating someone may look, but never mint or revoke
            // their API tokens.
            KinetixTeams::routes([...$middleware, 'kinetix.impersonation.protect:writes'])
                ->prefix("{$prefix}/tokens")
                ->group(function () use ($create) {
                    Route::get('/', [TokenController::class, 'index'])->name('kinetix.tokens.index');
                    Route::post('/', [TokenController::class, 'store'])->middleware($create)->name('kinetix.tokens.store');
                    Route::delete('{token}', [TokenController::class, 'destroy'])->name('kinetix.tokens.destroy');
                });
        });
    }

    /**
     * Wire the optional Onboarding module: self-service first-run checklist
     * endpoints (each user reads/updates only their own progress, team-aware).
     */
    protected function registerOnboarding(): void
    {
        if (! config('kinetix.onboarding.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('onboarding');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/onboarding")
                ->group(function () {
                    Route::get('/', [OnboardingController::class, 'index'])->name('kinetix.onboarding.index');
                    Route::post('complete', [OnboardingController::class, 'complete'])->name('kinetix.onboarding.complete');
                    Route::post('dismiss', [OnboardingController::class, 'dismiss'])->name('kinetix.onboarding.dismiss');
                });
        });
    }

    /**
     * Wire the optional Wizards module: the `kinetix.wizard:<slug>` gating
     * middleware alias (always registered so it can be used on app routes) and,
     * when enabled, the self-service completion endpoints.
     */
    protected function registerWizards(): void
    {
        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('kinetix.wizard', EnsureWizardCompleted::class);

        if (! config('kinetix.wizards.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('wizards');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/wizards")
                ->group(function () {
                    Route::get('{slug}', [WizardController::class, 'status'])->name('kinetix.wizards.status');
                    Route::post('{slug}/complete', [WizardController::class, 'complete'])->name('kinetix.wizards.complete');
                });
        });
    }

    /**
     * Wire the optional GDPR module: self-service "export my data" + account
     * deletion endpoints (each user acts only on their own account, team-aware
     * prefix, no admin ability).
     */
    protected function registerGdpr(): void
    {
        if (! config('kinetix.gdpr.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('gdpr');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            // Exporting or deleting someone's account is theirs alone to do.
            KinetixTeams::routes([...$middleware, 'kinetix.impersonation.protect'])
                ->prefix("{$prefix}/gdpr")
                ->group(function () {
                    Route::post('export', [GdprController::class, 'export'])->middleware(KinetixThrottle::middleware('kinetix-gdpr-export'))->name('kinetix.gdpr.export');
                    Route::post('delete', [GdprController::class, 'destroy'])->middleware(KinetixThrottle::middleware('kinetix-password'))->name('kinetix.gdpr.delete');
                });
        });
    }

    /**
     * Wire the optional Accessibility module: self-service per-user preference
     * endpoints (read/update only your own).
     */
    protected function registerAccessibility(): void
    {
        if (! config('kinetix.accessibility.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('accessibility');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/accessibility")
                ->group(function () {
                    Route::get('/', [AccessibilityController::class, 'index'])->name('kinetix.accessibility.index');
                    Route::post('/', [AccessibilityController::class, 'update'])->name('kinetix.accessibility.update');
                });
        });
    }

    /**
     * Wire the optional Connected Accounts module: authenticated link/unlink +
     * set-password management, plus an opt-in guest social-login flow. Requires
     * laravel/socialite in the host app.
     */
    protected function registerConnectedAccounts(): void
    {
        if (! config('kinetix.connected_accounts.enabled', false)) {
            return;
        }

        // Every endpoint here goes through Socialite. Registering the routes
        // without it turns a missing optional dependency into a fatal at request
        // time; warn at boot and stay out of the way instead.
        if (! class_exists(Socialite::class)) {
            BootWarnings::warn('connected_accounts.socialite',
                'Kinetix: `kinetix.connected_accounts.enabled` is true but laravel/socialite is not installed — '
                .'the connected-accounts routes were not registered. Install it with: composer require laravel/socialite'
            );

            return;
        }

        $this->routes(function (): void {
            $base       = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('connected_accounts');
            $prefix     = $base;

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($base);
            }

            // Guest login/registration via a provider (opt-in, no team prefix —
            // there is no team context before authentication).
            if (config('kinetix.connected_accounts.login_enabled', false)) {
                Route::middleware(['web'])
                    ->prefix("{$base}/connected-accounts/login")
                    ->group(function () {
                        Route::get('redirect/{provider}', [ConnectedAccountController::class, 'loginRedirect'])->name('kinetix.connected-accounts.login.redirect');
                        Route::get('callback/{provider}', [ConnectedAccountController::class, 'loginCallback'])->name('kinetix.connected-accounts.login.callback');
                    });
            }

            // The link callback is the redirect URI every provider console
            // registers one by one, so it is ONE URL for the whole app: never
            // under the team prefix or a team's host. A linked account belongs
            // to the user, not to a team; the callback reads no team data.
            Route::middleware($middleware)
                ->prefix("{$base}/connected-accounts")
                ->group(function () {
                    Route::get('callback/{provider}', [ConnectedAccountController::class, 'callback'])->middleware('kinetix.impersonation.protect')->name('kinetix.connected-accounts.callback');
                });

            // Authenticated link/unlink + set-password management.
            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/connected-accounts")
                ->group(function () {
                    Route::get('/', [ConnectedAccountController::class, 'index'])->name('kinetix.connected-accounts.index');
                    // Linking a provider (the redirect and callback are GETs that
                    // change the account), setting a password or unlinking would
                    // hand an impersonating admin a way back in: blocked.
                    Route::get('redirect/{provider}', [ConnectedAccountController::class, 'redirect'])->middleware('kinetix.impersonation.protect')->name('kinetix.connected-accounts.redirect');
                    Route::post('password', [ConnectedAccountController::class, 'password'])->middleware(['kinetix.impersonation.protect', KinetixThrottle::middleware('kinetix-password')])->name('kinetix.connected-accounts.password');
                    Route::delete('{account}', [ConnectedAccountController::class, 'destroy'])->middleware('kinetix.impersonation.protect')->name('kinetix.connected-accounts.destroy');
                });
        });
    }

    /**
     * Wire the optional Browser Sessions module: list the user's active sessions
     * and log out other devices (self-service, reads Laravel's sessions table).
     */
    protected function registerSessions(): void
    {
        if (! config('kinetix.sessions.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('sessions');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            // Logging the user's other devices out is theirs alone to do.
            KinetixTeams::routes([...$middleware, 'kinetix.impersonation.protect:writes'])
                ->prefix("{$prefix}/sessions")
                ->group(function () {
                    Route::get('/', [SessionController::class, 'index'])->name('kinetix.sessions.index');
                    Route::delete('others', [SessionController::class, 'destroyOthers'])->middleware(KinetixThrottle::middleware('kinetix-password'))->name('kinetix.sessions.destroy-others');
                });
        });
    }

    /**
     * Wire the optional Comments module: polymorphic, threaded comments on any
     * allowlisted model (self-service — each user edits/deletes only their own).
     */
    protected function registerComments(): void
    {
        if (! config('kinetix.comments.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('comments');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/comments")
                ->group(function () {
                    Route::get('/', [CommentController::class, 'index'])->name('kinetix.comments.index');
                    Route::post('/', [CommentController::class, 'store'])->name('kinetix.comments.store');
                    Route::put('{comment}', [CommentController::class, 'update'])->name('kinetix.comments.update');
                    Route::delete('{comment}', [CommentController::class, 'destroy'])->name('kinetix.comments.destroy');
                });
        });
    }

    /**
     * Wire the optional Tags module: polymorphic tagging endpoints (list, suggest,
     * sync) for allowlisted HasKinetixTags models.
     */
    protected function registerTags(): void
    {
        if (! config('kinetix.tags.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('tags');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/tags")
                ->group(function () {
                    Route::get('/', [TagController::class, 'index'])->name('kinetix.tags.index');
                    Route::get('suggest', [TagController::class, 'suggest'])->middleware([KinetixThrottle::middleware('kinetix-search'), KinetixLookupSlots::ALIAS])->name('kinetix.tags.suggest');
                    Route::post('sync', [TagController::class, 'sync'])->name('kinetix.tags.sync');
                });
        });
    }

    /**
     * Wire the optional Notification Preferences module: a self-service per-user
     * opt-in matrix of notification types × delivery channels.
     */
    protected function registerNotificationPreferences(): void
    {
        if (! config('kinetix.notification_preferences.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('notification_preferences');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/notification-preferences")
                ->group(function () {
                    Route::get('/', [NotificationPreferenceController::class, 'index'])->name('kinetix.notification-preferences.index');
                    Route::post('/', [NotificationPreferenceController::class, 'update'])->name('kinetix.notification-preferences.update');
                });
        });
    }

    /**
     * Wire the optional Notification Routing module: the
     * `notification_routing.manage` ability, the team's rule and group
     * endpoints, and the cleanup of a purged account's groups and rules.
     */
    protected function registerNotificationRouting(): void
    {
        if (! config('kinetix.notification_routing.enabled', false)) {
            return;
        }

        $this->platformWhenAppWide(app(PermissionRegistry::class)->feature('notification_routing'), 'notification_routing')
            ->label('kinetix.permission_feature_notification_routing')
            ->ability('manage', 'kinetix.permission_ability_manage_notification_routing');

        $this->app['events']->listen(GdprPurged::class, [RemovePurgedMember::class, 'handle']);

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('notification_routing');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/notification-routing")
                ->group(function () {
                    Route::get('/', [NotificationRoutingController::class, 'index'])->name('kinetix.notification-routing.index');
                    Route::get('audiences', [NotificationRoutingController::class, 'audiences'])->name('kinetix.notification-routing.audiences');
                    Route::get('recipients', [NotificationRoutingController::class, 'recipients'])->middleware(KinetixThrottle::middleware('kinetix-notification-routing'))->name('kinetix.notification-routing.recipients');
                    Route::post('routes', [NotificationRoutingController::class, 'store'])->name('kinetix.notification-routing.routes.store');
                    Route::put('routes/{route}', [NotificationRoutingController::class, 'update'])->name('kinetix.notification-routing.routes.update');
                    Route::delete('routes/{route}', [NotificationRoutingController::class, 'destroy'])->name('kinetix.notification-routing.routes.destroy');
                    Route::get('groups', [NotificationGroupController::class, 'index'])->name('kinetix.notification-routing.groups.index');
                    Route::post('groups', [NotificationGroupController::class, 'store'])->name('kinetix.notification-routing.groups.store');
                    Route::put('groups/{group}', [NotificationGroupController::class, 'update'])->name('kinetix.notification-routing.groups.update');
                    Route::delete('groups/{group}', [NotificationGroupController::class, 'destroy'])->name('kinetix.notification-routing.groups.destroy');
                    Route::post('groups/{group}/members', [NotificationGroupController::class, 'addMembers'])->name('kinetix.notification-routing.groups.members.store');
                    Route::delete('groups/{group}/members/{member}', [NotificationGroupController::class, 'removeMember'])->where('member', '.+')->name('kinetix.notification-routing.groups.members.destroy');
                });
        });
    }

    /**
     * Wire the optional Saved Views module: self-service per-user table presets
     * (search/filters/sort/columns) scoped to a view key.
     */
    protected function registerSavedViews(): void
    {
        if (! config('kinetix.saved_views.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('saved_views');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/saved-views")
                ->group(function () {
                    Route::get('/', [SavedViewController::class, 'index'])->name('kinetix.saved-views.index');
                    Route::post('/', [SavedViewController::class, 'store'])->name('kinetix.saved-views.store');
                    Route::put('{view}', [SavedViewController::class, 'update'])->name('kinetix.saved-views.update');
                    Route::delete('{view}', [SavedViewController::class, 'destroy'])->name('kinetix.saved-views.destroy');
                    Route::post('{view}/default', [SavedViewController::class, 'makeDefault'])->name('kinetix.saved-views.default');
                });
        });
    }

    /**
     * Wire the optional Announcements module: a self-service "what's new" feed
     * with a per-user unread badge.
     */
    protected function registerAnnouncements(): void
    {
        if (! config('kinetix.announcements.enabled', false)) {
            return;
        }

        // Authoring is opt-in: without a host definition only `local` may write,
        // so publishing an announcement can never be an accident in production.
        ModuleAccess::define('manageKinetixAnnouncements', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('announcements');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/announcements")
                ->group(function () {
                    Route::get('/', [AnnouncementController::class, 'index'])->name('kinetix.announcements.index');
                    Route::get('banner', [AnnouncementController::class, 'banner'])->name('kinetix.announcements.banner');
                    Route::post('seen', [AnnouncementController::class, 'seen'])->name('kinetix.announcements.seen');
                    Route::post('{announcement}/dismiss', [AnnouncementController::class, 'dismiss'])->name('kinetix.announcements.dismiss');

                    // Authoring (gated by `manageKinetixAnnouncements`).
                    Route::get('manage', [AnnouncementController::class, 'manage'])->name('kinetix.announcements.manage');
                    Route::post('/', [AnnouncementController::class, 'store'])->name('kinetix.announcements.store');
                    Route::put('{announcement}', [AnnouncementController::class, 'update'])->name('kinetix.announcements.update');
                    Route::delete('{announcement}', [AnnouncementController::class, 'destroy'])->name('kinetix.announcements.destroy');
                });
        });
    }

    /**
     * Wire the optional Locale module: a self-service language switcher. The
     * `kinetix.locale` middleware (apply persisted locale) is always aliased so
     * apps can add it to their web group; the switch endpoint is auth-optional
     * so it works on the login screen too.
     */
    protected function registerLocale(): void
    {
        $this->app['router']->aliasMiddleware('kinetix.locale', SetKinetixLocale::class);

        if (! config('kinetix.locale.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = ['web'];

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);

                if (class_exists(PermissionRegistrar::class)) {
                    $middleware[] = 'kinetix.permissions.team';
                }
            }

            KinetixTeams::routes($middleware)
                ->prefix($prefix)
                ->group(function () {
                    Route::post('locale', [LocaleController::class, 'update'])->name('kinetix.locale.update');
                });

            // A language is the reader's, not a team's: a guest (the login
            // screen, public docs) or a signed-in user outside the team pages
            // switches it too, at the unprefixed URL those pages call.
            if (config('kinetix.teams', false)) {
                Route::middleware(['web'])
                    ->prefix((string) config('kinetix.route_prefix', '_kinetix'))
                    ->post('locale', [LocaleController::class, 'update'])
                    ->name('kinetix.locale.switch');
            }
        });
    }

    /**
     * Wire the optional Presence module: register the presence channel
     * authorization (team-aware) so the frontend can show who's online. The
     * channel returns each authenticated member's id/name/avatar.
     */
    protected function registerPresence(): void
    {
        if (! config('kinetix.presence.enabled', false) || ! class_exists(Broadcast::class)) {
            return;
        }

        $manager = app(PresenceManager::class);

        Broadcast::channel(
            $manager->channelPattern(),
            fn (Model $user) => $manager->memberData($user),
        );
    }

    /**
     * Wire the optional Queue-metrics module: a read-only snapshot endpoint for
     * the <KinetixQueueStats> widget, gated by the `viewKinetixQueue` ability
     * (defaults to allow only in `local` — override the gate for production).
     */
    protected function registerQueue(): void
    {
        if (! config('kinetix.queue.enabled', false)) {
            return;
        }

        ModuleAccess::define('viewKinetixQueue', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('queue');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/queue")
                ->group(function () {
                    Route::get('/', [QueueController::class, 'index'])->name('kinetix.queue.index');
                    Route::post('retry', [QueueController::class, 'retry'])->name('kinetix.queue.retry');
                    Route::delete('failed', [QueueController::class, 'forget'])->name('kinetix.queue.forget');
                });
        });
    }

    /**
     * Wire the optional Mail Templates module: self-service CRUD + preview/test
     * for editable email templates, gated by the `viewKinetixMail` ability
     * (defaults to allow only in `local`).
     */
    protected function registerMailTemplates(): void
    {
        if (! config('kinetix.mail_templates.enabled', false)) {
            return;
        }

        ModuleAccess::define('viewKinetixMail', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('mail_templates');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/mail-templates")
                ->group(function () {
                    Route::get('/', [MailTemplateController::class, 'index'])->name('kinetix.mail-templates.index');
                    Route::post('/', [MailTemplateController::class, 'store'])->name('kinetix.mail-templates.store');
                    Route::post('preview', [MailTemplateController::class, 'preview'])->name('kinetix.mail-templates.preview');
                    Route::put('{template}', [MailTemplateController::class, 'update'])->name('kinetix.mail-templates.update');
                    Route::delete('{template}', [MailTemplateController::class, 'destroy'])->name('kinetix.mail-templates.destroy');
                    Route::post('{template}/test', [MailTemplateController::class, 'test'])->middleware(KinetixThrottle::middleware('kinetix-mail-test'))->name('kinetix.mail-templates.test');
                });
        });
    }

    /**
     * Wire the optional Health module: a read-only snapshot endpoint for the
     * <KinetixHealthStatus> widget (spatie/laravel-health). Gated by the
     * `viewKinetixHealth` ability (defaults to allow only in `local`).
     */
    protected function registerHealth(): void
    {
        if (! config('kinetix.health.enabled', false)) {
            return;
        }

        ModuleAccess::define('viewKinetixHealth', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('health');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/health")
                ->group(function () {
                    Route::get('/', [HealthController::class, 'index'])->name('kinetix.health.index');
                });
        });
    }

    /**
     * Wire the optional Reports Center module: large-dataset, queued,
     * DB-tracked report generation (progress, cancellation, retry, one-off
     * and recurring scheduling). Gated by the `viewKinetixReportsCenter`
     * ability (defaults to allow only in `local`). Distinct from the
     * lightweight, email-only `reports`/`ScheduledReport` system.
     */
    protected function registerReportsCenter(): void
    {
        if (! config('kinetix.reports_center.enabled', false)) {
            return;
        }

        ModuleAccess::define('viewKinetixReportsCenter', $this->app->environment('local'));

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('reports_center');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)->prefix("{$prefix}")->group(function () {
                Route::get('report-types', [ReportTypeController::class, 'index'])->name('kinetix.report-types.index');

                Route::get('report-runs', [ReportRunController::class, 'index'])->name('kinetix.report-runs.index');
                Route::post('report-runs/launch', [ReportRunController::class, 'launch'])->middleware(KinetixThrottle::middleware('kinetix-report-runs'))->name('kinetix.report-runs.launch');
                Route::post('report-runs/{run}/cancel', [ReportRunController::class, 'cancel'])->name('kinetix.report-runs.cancel');
                Route::post('report-runs/{run}/retry', [ReportRunController::class, 'retry'])->middleware(KinetixThrottle::middleware('kinetix-report-runs'))->name('kinetix.report-runs.retry');

                Route::get('report-schedules', [ReportScheduleController::class, 'index'])->name('kinetix.report-schedules.index');
                Route::post('report-schedules', [ReportScheduleController::class, 'store'])->name('kinetix.report-schedules.store');
                Route::put('report-schedules/{schedule}', [ReportScheduleController::class, 'update'])->name('kinetix.report-schedules.update');
                Route::delete('report-schedules/{schedule}', [ReportScheduleController::class, 'destroy'])->name('kinetix.report-schedules.destroy');
                Route::post('report-schedules/{schedule}/run-now', [ReportScheduleController::class, 'runNow'])->middleware(KinetixThrottle::middleware('kinetix-report-runs'))->name('kinetix.report-schedules.run-now');
            });

            // Registered WITHOUT the team prefix, same reasoning as the existing
            // export/GDPR download routes: also reached from a queued job's
            // notification link, which has no team route context at build time.
            Route::middleware($middleware)
                ->prefix((string) config('kinetix.route_prefix', '_kinetix'))
                ->group(function () {
                    Route::get('report-runs/{run}/download', [ReportRunController::class, 'download'])
                        ->name('kinetix.report-runs.download');
                });
        });
    }

    /**
     * Register the optional Confidential Fields module: the reveal-gate
     * unlock/lock endpoints, their gate, and the row binding listeners.
     */
    protected function registerConfidential(): void
    {
        if (! config('kinetix.confidential.enabled', false)) {
            return;
        }

        ModuleAccess::define('revealKinetixConfidential', $this->app->environment('local'));

        // Seal values to their row once it has a key, and re-seal a
        // replica's values before it is saved.
        $this->app->singleton(ConfidentialBinding::class);
        Event::listen('eloquent.created: *', [ConfidentialBinding::class, 'created']);
        Event::listen('eloquent.replicating: *', [ConfidentialBinding::class, 'replicating']);

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('confidential');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)->prefix("{$prefix}")->group(function () {
                Route::post('confidential/unlock', [ConfidentialController::class, 'unlock'])->middleware(KinetixThrottle::middleware('kinetix-password'))->name('kinetix.confidential.unlock');
                Route::post('confidential/lock', [ConfidentialController::class, 'lock'])->name('kinetix.confidential.lock');
            });
        });
    }

    /**
     * The `kinetix_*` props as shared at boot, so they can be shared again
     * on every request — the same closures, which the override guard below
     * compares by identity.
     *
     * @var array<string, mixed>
     */
    protected static array $sharedProps = [];

    /**
     * The display timezone for the shared config. Shared on every page, the
     * error page included, so an app callback that throws is reported and
     * read as "no zone" instead of breaking every response.
     */
    protected function sharedDisplayTimezone(): ?string
    {
        try {
            return DisplayTimezone::current();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Share again the props something flushed from Inertia's shared data
     * (see {@see ShareKinetixProps}). One still there is left alone — the
     * app replacing it is a mistake the override guard reports, not one to
     * paper over here.
     */
    public static function shareInertiaProps(): void
    {
        $shared = (array) Inertia::getShared();

        foreach (static::$sharedProps as $key => $value) {
            if (! array_key_exists($key, $shared)) {
                Inertia::share($key, $value);
            }
        }
    }

    /**
     * Share Kinetix config and notifications with Inertia page props.
     */
    protected function shareInertiaData(): void
    {
        Inertia::share('kinetix_config', function () {
            $routePrefix = config('kinetix.route_prefix', '_kinetix');

            // The team's ROUTE key (slug/uuid-aware) — the same value signed
            // descriptors are bound to, so an endpoint called under this
            // prefix always matches the team its descriptor was minted in.
            $teamKey = KinetixTeams::currentRouteKey();

            // With the team in the host (`kinetix.tenancy.domain`) the endpoints
            // hang off the bare prefix on the team's own subdomain.
            if ($teamKey !== null && ! KinetixTeams::inHost()) {
                $routePrefix = "{$teamKey}/{$routePrefix}";
            }

            return [
                'database'     => (bool) config('kinetix.notifications.database', false),
                'route_prefix' => $routePrefix,
                // Whether the team rides in the host: teamUrl() then leaves
                // app paths as they are instead of prefixing the team key.
                'team_in_host' => KinetixTeams::inHost(),
                // The folder the app is served from ('/portal'), '' at the
                // root: what precedes the team segment in the browser's URL.
                'base_path' => request()->getBaseUrl(),
                // Laravel's app timezone — the implicit timezone of every naive
                // date/time string the pickers produce. Their Today/Now presets
                // ask the clock HERE, never in the browser's timezone.
                'timezone' => KinetixTimezone::default(),
                // `kinetix.formats.display_timezone` for the current team (null
                // when unset): the zone useKinetixZonedTime shows and captures in.
                'display_timezone' => $this->sharedDisplayTimezone(),
                // The resolved team route key on its own, so the app can build
                // its OWN team-prefixed links (useKinetixTeams().teamUrl()) —
                // route_prefix is Kinetix's internal endpoint base, not a
                // general-purpose URL builder.
                'team' => $teamKey,
                // The active team's PRIMARY key when notifications are
                // team-scoped (matches the `team` stamp in notification
                // payloads, which route keys don't). Null otherwise.
                'team_id' => KinetixTeams::enabledFor('notifications')
                    ? KinetixTeams::currentTeamKey()
                    : null,
                // Database-mode fallback refresh interval in ms (0 = off):
                // without Echo, this is what keeps the bell live.
                'poll' => (int) config('kinetix.notifications.poll', 30000),
                // Bell toasts on screen at once (0 = off); the rest fold into
                // one summary toast.
                'max_toasts' => max(0, (int) config('kinetix.notifications.max_toasts', 3)),
                'sound'      => [
                    'enabled' => (bool) config('kinetix.notifications.sound.enabled', true),
                    'path'    => config('kinetix.notifications.sound.path', '/vendor/kinetix/notification.wav'),
                ],
                // `reduced` stills the JS-driven motion (transition presets,
                // auto-rotation) for everyone; anything else is `full`.
                'motion' => config('kinetix.motion') === 'reduced' ? 'reduced' : 'full',
                // Whether Markdown images open in the lightbox (a component's
                // `lightbox` prop wins).
                'lightbox' => [
                    'markdown' => (bool) config('kinetix.lightbox.markdown', true),
                ],
                // The search guardrails the inputs mirror: the typed term is
                // capped client-side too (null = uncapped). Config only, no
                // queries.
                'search' => [
                    'min_chars'  => SearchTerm::minChars(),
                    'max_length' => SearchTerm::maxLength(),
                    ...SearchTerm::clientSettings(),
                ],
                // The palette's own gate has to agree with the endpoint's, or
                // it fires requests the server answers with an empty payload.
                'spotlight' => [
                    'min_chars' => SpotlightController::minChars(),
                    // Off, the layout host never downloads the palette.
                    'enabled' => (bool) config('kinetix.spotlight.enabled', false),
                ],
                // Whether the bell loads Echo at all: off, the client never
                // downloads @laravel/echo-vue and stays on database polling.
                'realtime'     => $this->realtimeEnabled(),
                'broadcasting' => $this->getBroadcastingConfig(),
            ];
        });

        // One-shot toast flashed by a controller (`->with('kinetix_toast', …)`).
        // Shared as `always`, so a partial reload (`only: ['table']`) still
        // delivers it instead of letting the session flash expire unseen.
        // Accepts a plain string (→ success) or ['type' => …, 'message' => …];
        // the uuid lets the client fire the SAME message twice in a row.
        // <KinetixToaster /> watches this prop and shows the toast.
        Inertia::share('kinetix_toast', Inertia::always(function () {
            $toast = session('kinetix_toast');

            if ($toast === null) {
                return null;
            }

            if (is_string($toast)) {
                $toast = ['type' => 'success', 'message' => $toast];
            }

            if (! is_array($toast) || ! is_string($toast['message'] ?? null)) {
                return null;
            }

            return [
                'type' => in_array($toast['type'] ?? null, ['success', 'error', 'info', 'warning'], true)
                    ? $toast['type']
                    : 'success',
                'message' => $toast['message'],
                'id'      => (string) Str::uuid(),
            ];
        }));

        // Alerts that outlive one page (KinetixFlash::alert()->keep() /
        // ->untilDismissed()); one-shot toasts and alerts ride Inertia's own
        // `flash` instead. <KinetixFlashAlerts /> renders both.
        Inertia::share('kinetix_alerts', fn (): array => KinetixFlash::persistentAlerts());

        // One-shot toasts and alerts on an inertia-laravel without a flash
        // channel (< 2.0.16). Null on anything newer, where they ride `flash`.
        Inertia::share('kinetix_flash', Inertia::always(fn (): ?array => KinetixFlash::legacyPayload()));

        // The alerts this user closed for good, so a `permanent` <KinetixAlert>
        // never renders again on any device. Null = the module is off, which
        // tells the client a permanent close has no server to go to.
        Inertia::share('kinetix_dismissals', function (): ?array {
            $user = auth()->user();

            if (! config('kinetix.dismissals.enabled', false) || ! $user instanceof Model) {
                return null;
            }

            return KinetixDismissals::keysFor($user);
        });

        // The bell's feed; its poll reads the same through the JSON endpoint.
        Inertia::share('kinetix_notifications', static fn (): array => NotificationFeed::for(auth()->user()));

        // The authenticated user's resolved permission keys + role names, so the
        // SPA can gate UI (useKinetixCan / <Can>) without the host app having to
        // wire its own HandleInertiaRequests. Empty unless the feature is on.
        Inertia::share('kinetix_permissions', fn () => KinetixSharedProps::once('kinetix_permissions', ['permissions'], function () {
            $user = auth()->user();

            if (! config('kinetix.permissions.enabled', false) || $user === null) {
                return ['enabled' => false, 'permissions' => [], 'roles' => [], 'isSuperAdmin' => false];
            }

            $isSuperAdmin = SuperAdmin::check($user);

            // Start from the user's stored permission names…
            $permissions = method_exists($user, 'getAllPermissions')
                ? $user->getAllPermissions()->pluck('name')->all()
                : [];

            // …then add any registered permission the Gate grants DYNAMICALLY —
            // through a `Gate::before` bypass rather than a stored row. Without
            // this the SPA's can() map is empty for such users and the UI hides
            // features the server would actually authorize. Super-admins are
            // skipped entirely (useKinetixCan short-circuits on the flag).
            if (! $isSuperAdmin) {
                $permissions = [...$permissions, ...$this->dynamicallyGrantedPermissions($user, $permissions)];
            }

            return [
                'enabled'     => true,
                'permissions' => array_values(array_unique($permissions)),
                'roles'       => method_exists($user, 'getRoleNames')
                    ? $user->getRoleNames()->values()->all()
                    : [],
                // Mirror the server-side Gate::before bypass so the SPA doesn't
                // hide UI from a super-admin (who holds the role, not the perms).
                'isSuperAdmin' => $isSuperAdmin,
            ];
        }));

        // The authorized product tours + the user's seen ids (database driver),
        // for the global <KinetixTours /> host and the tours pinia store.
        Inertia::share('kinetix_tours', fn () => KinetixSharedProps::once('kinetix_tours', ['tours'], function () {
            if (! config('kinetix.tours.enabled', false) || ! auth()->check()) {
                return ['enabled' => false, 'driver' => 'local', 'tours' => [], 'seen' => [], 'skipWhenAutomated' => true];
            }

            $driver = (string) config('kinetix.tours.driver', 'local');
            $user   = auth()->user();

            $seen = [];

            if ($driver === 'database') {
                $seen = TourState::seenBy($user);
            }

            return [
                'enabled' => true,
                'driver'  => $driver,
                // Serialized here, per request: titleKey()/descriptionKey()
                // translate after the locale middleware has run.
                'tours'             => app(TourRegistry::class)->authorizedFor($user),
                'seen'              => $seen,
                'skipWhenAutomated' => (bool) config('kinetix.tours.skip_when_automated', true),
            ];
        }));

        // The billable's current plan (slug/name + the features JSON), so the
        // SPA can gate menus/buttons by plan capability or usage limit via
        // useKinetixPlan() / <KinetixPlanFeature> without any controller code.
        // Sent on every visit, never kept: the plan changes from provider
        // webhooks, outside the user's session (KinetixSharedProps::NEVER_ONCE).
        Inertia::share('kinetix_billing', function () {
            if (! config('kinetix.billing.enabled', false) || ! auth()->check()) {
                return ['enabled' => false, 'plan' => null];
            }

            try {
                $plan = BillingManager::resolve()->currentPlan();
            } catch (\Throwable) {
                // No billable resolvable for this request — share "no plan"
                // rather than breaking every page load.
                $plan = null;
            }

            return [
                'enabled' => true,
                'plan'    => $plan === null ? null : [
                    'slug'     => $plan->slug,
                    'name'     => $plan->name,
                    'features' => (array) ($plan->features ?? []),
                ],
                // Where <KinetixPlanGate>'s upsell CTA sends users to upgrade.
                'upgradeUrl' => config('kinetix.billing.upgrade_url'),
                // App-wide <KinetixPlanLock> presentation defaults.
                'lock' => [
                    'variant'    => config('kinetix.billing.lock.variant', 'card'),
                    'modal'      => (bool) config('kinetix.billing.lock.modal', true),
                    'blur'       => (bool) config('kinetix.billing.lock.blur', true),
                    'badgeLabel' => config('kinetix.billing.lock.badge_label'),
                ],
            ];
        });

        // Whether the current session is an impersonation, for <KinetixImpersonationBanner>.
        Inertia::share('kinetix_impersonation', function () {
            $manager = app(ImpersonationManager::class);

            if (! config('kinetix.impersonation.enabled', false) || ! $manager->isImpersonating()) {
                return ['active' => false];
            }

            $user = auth()->user();

            return [
                'active' => true,
                'user'   => [
                    'id'   => $user?->getAuthIdentifier(),
                    'name' => $user instanceof Model ? $user->getAttribute('name') : null,
                ],
            ];
        });

        // Cookie consent bar config, for <KinetixCookieConsent>. Whether the
        // visitor has already responded is resolved client-side (a plain
        // browser cookie, no server round-trip) — this only ships the
        // configurable bits.
        Inertia::share('kinetix_cookie_consent', fn () => KinetixSharedProps::once('kinetix_cookie_consent', ['cookie_consent'], static fn (): array => CookieConsent::shared()));

        // Resolved feature flags for the current scope, for useKinetixFeature / <KinetixFeature>.
        Inertia::share('kinetix_features', fn () => KinetixSharedProps::once('kinetix_features', ['features'], function () {
            if (! config('kinetix.features.enabled', false)) {
                return [];
            }

            return app(FeatureManager::class)->all();
        }));

        // Every declared entitlement resolved to {allowed, reason, remaining},
        // so the SPA gates on exactly the composition the server enforces —
        // and knows WHY something is denied, which is the difference between
        // hiding a button and showing an upgrade padlock. Verdicts are
        // memoized per request, so this share re-uses whatever the controller
        // already asked rather than evaluating a second time. Never kept between
        // visits: verdicts compose the plan, which changes from provider
        // webhooks outside the user's session (KinetixSharedProps::NEVER_ONCE).
        Inertia::share('kinetix_entitlements', function () {
            if (! config('kinetix.entitlements.enabled', false)) {
                return ['enabled' => false, 'entitlements' => []];
            }

            return [
                'enabled'      => true,
                'entitlements' => app(EntitlementRegistry::class)->resolveShared(),
            ];
        });

        // The password policy as it applies to the current user, so the SPA can
        // warn before expiry and explain a forced change without a round trip.
        Inertia::share('kinetix_credentials', fn () => app(PasswordPolicy::class)->state(auth()->user()));

        // The current user's accessibility preferences (applied by the
        // KinetixAccessibility Vue plugin), or the configured defaults.
        Inertia::share('kinetix_accessibility', fn () => KinetixSharedProps::once('kinetix_accessibility', ['accessibility'], function () {
            if (! config('kinetix.accessibility.enabled', false)) {
                return null;
            }

            $user = auth()->user();

            return $user instanceof Model
                ? app(AccessibilityManager::class)->for($user)
                : AccessibilityData::fromArray((array) config('kinetix.accessibility.defaults', []));
        }));

        // Supported locales + the active one, for <KinetixLanguageSwitcher>.
        Inertia::share('kinetix_locale', fn () => KinetixSharedProps::once('kinetix_locale', ['locale'], function () {
            if (! config('kinetix.locale.enabled', false)) {
                return ['enabled' => false, 'current' => null, 'locales' => [], 'regions' => KinetixLocale::regions()];
            }

            $manager = app(LocaleManager::class);

            return [
                'enabled' => true,
                'current' => $manager->current(),
                'locales' => $manager->options(),
                'regions' => KinetixLocale::regions(),
            ];
        }));

        // The unread badge + the banner feed, so the header trigger and the
        // banner render from the page payload instead of each firing their own
        // request on every mount — which, in an app whose layout is not
        // persistent, is one round-trip per navigation.
        Inertia::share('kinetix_announcements', function () {
            $user = auth()->user();

            if (! config('kinetix.announcements.enabled', false)
                || ! config('kinetix.announcements.share', true)
                || ! $user instanceof Model) {
                return null;
            }

            return app(AnnouncementManager::class)->sharedState($user);
        });

        // The setup checklist, so <KinetixOnboardingChecklist> renders from the
        // page payload instead of fetching on mount. The sidebar variant lives
        // in the layout — on every page — so that fetch was a round-trip per
        // navigation for a list that changes a handful of times per account.
        Inertia::share('kinetix_onboarding', fn () => KinetixSharedProps::once('kinetix_onboarding', ['onboarding'], function () {
            $user = auth()->user();

            if (! config('kinetix.onboarding.enabled', false)
                || ! config('kinetix.onboarding.share', true)
                || ! $user instanceof Model) {
                return null;
            }

            return app(OnboardingManager::class)->for($user);
        }));

        // The user's teams + switch URLs, for <KinetixTeamSwitcher>.
        Inertia::share('kinetix_teams', fn () => KinetixSharedProps::once('kinetix_teams', ['team_switcher'], static fn () => app(TeamSwitcherManager::class)->payload()));

        // The (team-resolved) presence channel, for <KinetixOnlineUsers>.
        Inertia::share('kinetix_presence', fn () => app(PresenceManager::class)->state());

        // Queue widget config (enabled + poll interval), for <KinetixQueueStats>.
        Inertia::share('kinetix_queue', fn () => KinetixSharedProps::once('kinetix_queue', ['queue'], static fn (): array => [
            'enabled' => (bool) config('kinetix.queue.enabled', false),
            'poll'    => (int) config('kinetix.queue.poll', 5000),
        ]));

        // Health widget config (enabled + poll interval), for <KinetixHealthStatus>.
        Inertia::share('kinetix_health', fn () => KinetixSharedProps::once('kinetix_health', ['health'], static fn (): array => [
            'enabled' => (bool) config('kinetix.health.enabled', false),
            'poll'    => (int) config('kinetix.health.poll', 30000),
        ]));

        // Reports Center config (enabled + poll interval), for the launcher /
        // runs table / schedules list components.
        Inertia::share('kinetix_reports_center', fn () => KinetixSharedProps::once('kinetix_reports_center', ['reports_center'], static fn (): array => [
            'enabled' => (bool) config('kinetix.reports_center.enabled', false),
            'poll'    => (int) config('kinetix.reports_center.poll', 5000),
        ]));

        // Confidential fields: reveal-gate state for the header unlock widget.
        Inertia::share('kinetix_confidential', function () {
            $unlockedUntil = config('kinetix.confidential.enabled', false)
                ? app(ConfidentialManager::class)->unlockedUntil()
                : null;

            return [
                'enabled'       => (bool) config('kinetix.confidential.enabled', false),
                'ttlMinutes'    => (int) config('kinetix.confidential.reveal_ttl_minutes', 5),
                'unlockedUntil' => $unlockedUntil?->toIso8601String(),
            ];
        });

        // Shared props are display, never the gate: a URL naming a team that
        // isn't the user's gives them no team instead of a 404, which an
        // error page rendering them for that same URL could not catch.
        foreach ((array) Inertia::getShared() as $key => $value) {
            if (str_starts_with((string) $key, 'kinetix_') && $value instanceof Closure) {
                Inertia::share((string) $key, static fn (): mixed => KinetixTeams::withoutAborting($value));
            }
        }

        static::$sharedProps = array_filter(
            (array) Inertia::getShared(),
            static fn (mixed $value, string $key): bool => str_starts_with($key, 'kinetix_'),
            ARRAY_FILTER_USE_BOTH,
        );

        $this->guardSharedPropsFromOverrides();
    }

    /**
     * Warn (in local only) when the host replaces one of the `kinetix_*` Inertia
     * props instead of extending it.
     *
     * `HandleInertiaRequests::share()` is merged over what the package shared, so
     * a host returning its own `kinetix_permissions` key wins **silently** — the
     * components keep reading the prop, they just read the host's shape, and
     * `can()` starts returning false everywhere with nothing in the logs. The
     * check compares prop identity after the response is built, so it costs
     * nothing in production (never registered) and nothing per-check in local.
     */
    protected function guardSharedPropsFromOverrides(): void
    {
        if (! $this->app->isLocal()) {
            return;
        }

        /** @var array<string, mixed> $ours */
        $ours = array_filter(
            (array) Inertia::getShared(),
            static fn (mixed $value, string $key): bool => str_starts_with($key, 'kinetix_'),
            ARRAY_FILTER_USE_BOTH,
        );

        Event::listen(RequestHandled::class, static function () use ($ours): void {
            static $warned = [];

            foreach ($ours as $key => $callback) {
                if (isset($warned[$key]) || Inertia::getShared($key) === $callback) {
                    continue;
                }

                $warned[$key] = true;

                Log::warning(
                    "Kinetix: the Inertia prop `{$key}` was replaced by the application (most likely a "
                    ."`{$key}` key returned from HandleInertiaRequests::share(), which is merged OVER the "
                    .'package\'s). Kinetix components read this prop and now see your shape instead — remove '
                    .'the key and share your own data under a different name; Kinetix keeps these props '
                    .'up to date for you.'
                );
            }
        });
    }

    /**
     * Registered abilities the Gate grants this user WITHOUT a stored row, for
     * the `kinetix_permissions` prop.
     *
     * Kinetix used to answer this by asking the Gate about every registered
     * ability, once per request. That is quadratic in disguise — spatie's
     * `Gate::before` scans the user's permission collection for each one, and
     * an ability that isn't synced yet costs a thrown exception on top. On a
     * 280-key catalog it measured ~40ms of pure overhead on every full page
     * load, all of it to discover grants that in practice are all-or-nothing.
     *
     * Modes (`kinetix.permissions.dynamic_grants`):
     *
     *  - `auto` (default) — the owner bypass answered ONCE (one ownership
     *    verdict, then {@see TeamOwner::filter()} picks the abilities in its
     *    scope with no Gate call), plus any ability the app explicitly defined
     *    on the Gate — which is how an ability the scope excludes, or a
     *    platform ability, can still reach the SPA. This covers every dynamic
     *    grant Kinetix itself documents, scoped bypass included.
     *  - `sweep` — additionally ask the Gate about every registered ability.
     *    Needed only when the app registers its OWN `Gate::before` over
     *    registry keys — which the permissions docs advise against, because a
     *    hand-written blanket bypass also short-circuits model policies.
     *  - `off` — stored rows only.
     *
     * @param  array<int, string> $stored the user's stored permission names
     * @return array<int, string>
     */
    protected function dynamicallyGrantedPermissions(mixed $user, array $stored): array
    {
        $mode = (string) config('kinetix.permissions.dynamic_grants', 'auto');

        if ($mode === 'off') {
            return [];
        }

        $registry   = app(PermissionRegistry::class);
        $candidates = array_values(array_diff($registry->allPermissions(), $stored));

        if ($candidates === []) {
            return [];
        }

        // The documented dynamic grant: one ownership verdict, then the same
        // scope predicate the owner Gate::before applies. Abilities outside the
        // scope fall through to the regular discovery below.
        $owned = [];

        if (TeamOwner::enabled() && TeamOwner::check($user)) {
            $owned      = TeamOwner::filter($candidates);
            $candidates = array_values(array_diff($candidates, $owned));

            if ($candidates === []) {
                return $owned;
            }
        }

        $gate = Gate::forUser($user);

        if ($mode === 'sweep') {
            return [...$owned, ...array_values(array_filter(
                $candidates,
                static fn (string $ability): bool => $gate->allows($ability),
            ))];
        }

        // `auto`: only abilities the app actually defined can still differ from
        // the stored set — `Gate::has()` is an array lookup, so the expensive
        // `allows()` runs for a handful of keys instead of the whole catalog.
        return [...$owned, ...array_values(array_filter(
            $candidates,
            static fn (string $ability): bool => Gate::has($ability) && $gate->allows($ability),
        ))];
    }

    /**
     * Whether notifications reach the browser in real time: Kinetix's own
     * broadcast switch or Echo block is on, or the app broadcasts through a
     * driver that delivers somewhere (`null` and `log` never reach a socket).
     */
    protected function realtimeEnabled(): bool
    {
        if (Notification::shouldBroadcast()) {
            return true;
        }

        $connection = config('broadcasting.default');

        return is_string($connection) && ! in_array($connection, ['', 'null', 'log'], true);
    }

    /**
     * Build the broadcasting config to share with the frontend.
     * Only exposes public-safe (VITE_-prefixed equivalent) values.
     *
     * @return array<string, mixed>|null
     */
    protected function getBroadcastingConfig(): ?array
    {
        $echoConfig = config('kinetix.broadcasting.echo');

        if (empty($echoConfig)) {
            return null;
        }

        return $echoConfig;
    }

    /**
     * Register routing for handling notification actions in the database.
     */
    /**
     * The close endpoint of the session alerts. Not team-prefixed and not
     * behind `auth`: the alerts belong to the session, not to a team or an
     * account, and they show on guest pages too. The URL ships with each
     * alert, so the client never builds it.
     */
    protected function registerFlashRoutes(): void
    {
        $prefix = config('kinetix.route_prefix', '_kinetix');

        Route::middleware(['web'])
            ->prefix("{$prefix}/flash")
            ->group(function () {
                Route::post('{id}/dismiss', [FlashController::class, 'dismiss'])
                    ->where('id', '[A-Za-z0-9._:-]{1,100}')
                    ->name('kinetix.flash.dismiss');
            });
    }

    /**
     * Wire the optional Dismissals module: the endpoints a `permanent`
     * `<KinetixAlert>` close reports to. The keys reach the page through the
     * `kinetix_dismissals` prop.
     */
    protected function registerDismissals(): void
    {
        if (! config('kinetix.dismissals.enabled', false)) {
            return;
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('dismissals');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)
                ->prefix("{$prefix}/dismissals")
                ->group(function () {
                    Route::post('/', [DismissalController::class, 'store'])->name('kinetix.dismissals.store');
                    Route::delete('{key}', [DismissalController::class, 'destroy'])
                        ->where('key', '[A-Za-z0-9._:-]{1,191}')
                        ->name('kinetix.dismissals.destroy');
                });
        });
    }

    protected function registerNotificationRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('notifications');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/notifications")
            ->group(function () {
                // The bell's JSON feed: its poll reads this instead of
                // partially reloading the page, which re-ran the host's
                // controller every 30 seconds per open tab.
                Route::get('/', [NotificationController::class, 'index'])
                    ->name('kinetix.notifications.index');

                Route::post('{id}/read', [NotificationController::class, 'read'])
                    ->name('kinetix.notifications.read');

                Route::post('read-all', [NotificationController::class, 'readAll'])
                    ->name('kinetix.notifications.read-all');

                Route::delete('clear-all', [NotificationController::class, 'clearAll'])
                    ->name('kinetix.notifications.clear-all');

                Route::delete('{id}', [NotificationController::class, 'destroy'])
                    ->name('kinetix.notifications.delete');
            });
    }

    /**
     * Register routing for handling inline table edits.
     */
    protected function registerTableRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('tables');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/tables")
            ->group(function () {
                Route::post('cell-update', [TableWriteController::class, 'cellUpdate'])
                    ->name('kinetix.tables.cell-update');

                Route::post('reorder', [TableWriteController::class, 'reorder'])
                    ->name('kinetix.tables.reorder');

                // Server-side bulk action over selected rows: resolves ids
                // through the table's signed scope and authorizes each record
                // before running the registered BulkAction's handle().
                Route::post('bulk-action', BulkActionController::class)
                    ->name('kinetix.tables.bulk-action');

                // Deferred table aggregates (Table::deferStats()): rebuilds the
                // table from its resource and returns only {stats, summaries}
                // over the current filtered window.
                Route::post('aggregates', AggregatesController::class)
                    ->name('kinetix.tables.aggregates');

                // Server-side form action: reconstructs the FormAction's form to
                // validate the submitted values, resolves any record through the
                // table's signed scope and authorizes it, then runs the handler.
                Route::post('form-action', FormActionController::class)
                    ->name('kinetix.tables.form-action');
                Route::post('form-action/form', [FormActionController::class, 'form'])
                    ->name('kinetix.tables.form-action.form');

                // Kanban card move: set a record's status column to a target
                // status, guarded by the board's signed descriptor (statuses,
                // move scope) and the host's policy.
                Route::post('kanban-move', KanbanMoveController::class)
                    ->name('kinetix.tables.kanban-move');

                // Calendar event move: reschedule a record to a new start
                // instant (end shifts by the same delta), guarded by the
                // calendar's signed descriptor and the host's policy.
                Route::post('calendar-move', CalendarMoveController::class)
                    ->name('kinetix.tables.calendar-move');

                // Calendar event resize: give a record a new end instant
                // (the start stays), under the same descriptor and policy.
                Route::post('calendar-resize', [CalendarMoveController::class, 'resize'])
                    ->name('kinetix.tables.calendar-resize');

                // TableRepeater autosave: create/update/delete a single row on the
                // bound relation, guarded by the field's signed descriptor.
                Route::post('table-repeater', [TableRepeaterController::class, 'store'])->name('kinetix.table-repeater.store');
                Route::put('table-repeater', [TableRepeaterController::class, 'update'])->name('kinetix.table-repeater.update');
                Route::delete('table-repeater', [TableRepeaterController::class, 'destroy'])->name('kinetix.table-repeater.destroy');

                // Relation manager BelongsToMany attach/detach, guarded by the
                // manager's signed descriptor + the parent's `update` policy.
                Route::post('relations/attachable', [RelationManagerController::class, 'attachable'])->middleware([KinetixThrottle::middleware('kinetix-relation-picker'), KinetixLookupSlots::ALIAS])->name('kinetix.relations.attachable');
                Route::post('relations/attach', [RelationManagerController::class, 'attach'])->name('kinetix.relations.attach');
                Route::post('relations/detach', [RelationManagerController::class, 'detach'])->name('kinetix.relations.detach');
                Route::post('relations/associable', [RelationManagerController::class, 'associable'])->middleware([KinetixThrottle::middleware('kinetix-relation-picker'), KinetixLookupSlots::ALIAS])->name('kinetix.relations.associable');
                Route::post('relations/associate', [RelationManagerController::class, 'associate'])->name('kinetix.relations.associate');
                Route::post('relations/dissociate', [RelationManagerController::class, 'dissociate'])->name('kinetix.relations.dissociate');

                // Relation-manager modal CRUD: `record` returns a fresh
                // form/infolist (XHR/JSON); the rest persist THROUGH the
                // parent relationship and redirect back (Inertia) so the
                // hosting page reloads with fresh data.
                Route::post('relations/record/resolve', [RelationManagerController::class, 'record'])->name('kinetix.relations.record.resolve');
                Route::post('relations/record', [RelationManagerController::class, 'storeRecord'])->name('kinetix.relations.record.store');
                Route::put('relations/record', [RelationManagerController::class, 'updateRecord'])->name('kinetix.relations.record.update');
                Route::delete('relations/record', [RelationManagerController::class, 'destroyRecord'])->name('kinetix.relations.record.destroy');

                // Simple-resource in-table modal CRUD (Table::recordModals()).
                // `resolve` returns a fresh form/infolist (XHR/JSON); the rest
                // persist and redirect back so the index reloads with fresh data.
                Route::post('record/resolve', [RecordModalController::class, 'resolve'])->name('kinetix.tables.record.resolve');
                Route::post('record', [RecordModalController::class, 'store'])->name('kinetix.tables.record.store');
                Route::put('record', [RecordModalController::class, 'update'])->name('kinetix.tables.record.update');
                Route::delete('record', [RecordModalController::class, 'destroy'])->name('kinetix.tables.record.destroy');
            });
    }

    /**
     * Register routing for the import preview and dispatch flow.
     */
    protected function registerImportRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('imports');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/imports")
            ->group(function () {
                Route::get('template', [ImportController::class, 'template'])
                    ->name('kinetix.imports.template');

                Route::post('upload', [ImportController::class, 'upload'])
                    ->name('kinetix.imports.upload');

                Route::post('preview', [ImportController::class, 'preview'])
                    ->name('kinetix.imports.preview');

                Route::post('start', [ImportController::class, 'start'])
                    ->name('kinetix.imports.start');
            });
    }

    /**
     * Register the file-upload endpoints for the FileUpload form field.
     */
    protected function registerUploadRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('uploads');

        if (config('kinetix.teams', false)) {
            $prefix = KinetixTeams::routePrefix($prefix);
        }

        KinetixTeams::routes($middleware)
            ->prefix("{$prefix}/uploads")
            ->group(function () {
                Route::post('store', [UploadController::class, 'store'])
                    ->middleware(KinetixThrottle::middleware('kinetix-uploads'))
                    ->name('kinetix.uploads.store');

                Route::post('delete', [UploadController::class, 'delete'])
                    ->name('kinetix.uploads.delete');
            });

        // Remote options for searchable Select fields (token-guarded).
        KinetixTeams::routes($this->moduleMiddleware('forms'))
            ->prefix("{$prefix}/forms")
            ->group(function () {
                Route::post('search', SearchController::class)
                    ->middleware([KinetixThrottle::middleware('kinetix-search'), KinetixLookupSlots::ALIAS])
                    ->name('kinetix.forms.search');

                // States / cities for an AddressPicker in locations mode. GET
                // so the browser can cache the answers.
                Route::get('locations', LocationController::class)
                    ->name('kinetix.forms.locations');

                // Address search for a map field. GET so the browser can
                // cache the answers; throttled, since each one may cost the
                // app a paid geocoding request.
                Route::get('geocode', GeocodeController::class)
                    ->middleware(KinetixThrottle::middleware('kinetix-geocode'))
                    ->name('kinetix.forms.geocode');

                // Server-driven reactivity ($get/$set): rebuilds the form from
                // its signed descriptor and returns the schema recomputed
                // against the in-flight state.
                // Throttled like Spotlight: every debounced keystroke in a
                // live field is a request that rebuilds the whole form.
                Route::post('recompute', FormRecomputeController::class)
                    ->middleware(KinetixThrottle::middleware('kinetix-recompute'))
                    ->name('kinetix.forms.recompute');
            });
    }

    /**
     * Mark a module's feature platform-level ({@see Feature::platform()}) when
     * the app has teams but the module is kept app-wide
     * (`kinetix.{module}.teams` = false): its data is then one list shared by
     * every team, so a team owner must not manage it through the owner bypass,
     * and only a super-admin may grant its abilities.
     */
    private function platformWhenAppWide(Feature $feature, string $module): Feature
    {
        if (config('kinetix.teams', false) && ! KinetixTeams::enabledFor($module)) {
            $feature->platform();
        }

        return $feature;
    }

    /**
     * The middleware a module's authenticated routes carry: the configured
     * `kinetix.middleware` stack; `kinetix.permissions.team` when the routes
     * are team-prefixed, teams are on and spatie is installed (policy checks
     * must see the URL team's roles); then the host's own
     * `kinetix.module_middleware.{module}` — the hook that gates a module on
     * a plan, a feature flag or any check of the host's, on the server.
     *
     * Guest and signed routes (activation links, inbound channel webhooks,
     * public docs, social login) don't use it.
     *
     * @return list<string>
     */
    private function moduleMiddleware(string $module, bool $teamRouted = true): array
    {
        $middleware = array_values((array) config('kinetix.middleware', ['web', 'auth']));

        if ($teamRouted && config('kinetix.teams', false) && class_exists(PermissionRegistrar::class)) {
            $middleware[] = 'kinetix.permissions.team';
        }

        // Successful writes here change what a kept shared prop shows.
        if (in_array($module, KinetixSharedProps::SOURCE_MODULES, true)) {
            $middleware[] = 'kinetix.shared-props';
        }

        return [...$middleware, ...array_values((array) config("kinetix.module_middleware.{$module}", []))];
    }

    /**
     * Run a block that only REGISTERS ROUTES; skipped when the app serves
     * cached routes (`php artisan route:cache`), which already hold them.
     * Gates, abilities, listeners, broadcast channels and middleware aliases
     * never go in here: the cache doesn't hold those.
     */
    private function routes(callable $register): void
    {
        $this->routesCached ??= $this->app instanceof CachesRoutes && $this->app->routesAreCached();

        if ($this->routesCached) {
            return;
        }

        $register();
    }

    /**
     * Clear what must not outlive a single request or queued job
     * ({@see KinetixStateReset}): now, at the start of every queued job and of
     * every Octane request.
     *
     * A job on a `sync`-driver connection (whatever the connection is
     * called) runs inside the HTTP request that dispatched it, so its reset
     * keeps spatie's team id: clearing it would break the rest of that
     * request.
     */
    protected function registerStateReset(): void
    {
        KinetixStateReset::run(false);

        Event::listen(MigrationsEnded::class, static fn () => SearchScope::flush());

        Event::listen(JobProcessing::class, static function (JobProcessing $event): void {
            KinetixStateReset::run(! self::runsInline($event));
        });

        if (class_exists(OctaneRequestReceived::class)) {
            Event::listen(OctaneRequestReceived::class, static function (): void {
                KinetixStateReset::run(true);
            });
        }
    }

    /**
     * Whether a job runs inside the current process's request: a `sync`
     * driver job, recognised by the job itself or the connection's DRIVER —
     * never by the connection's name, which the app chooses.
     */
    private static function runsInline(JobProcessing $event): bool
    {
        if ($event->job instanceof SyncJob) {
            return true;
        }

        return config("queue.connections.{$event->connectionName}.driver") === 'sync';
    }

    /**
     * Register the optional Billing module: the `plan.feature` (dot-path) and
     * `kinetix.plan` (capability, upsell-aware) middleware aliases, the
     * `billing.view` / `billing.manage` abilities and, when enabled, the
     * bundled billing routes.
     */
    protected function registerBilling(): void
    {
        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('plan.feature', PlanFeatureMiddleware::class);
        $router->aliasMiddleware('kinetix.plan', EnsurePlanCapability::class);

        if (config('kinetix.billing.enabled', false)) {
            app(PermissionRegistry::class)->feature('billing')
                ->label('kinetix.permission_feature_billing')
                ->ability('view', 'kinetix.permission_ability_view')
                ->ability('manage', 'kinetix.permission_ability_manage_billing');
        }

        if (config('kinetix.billing.enabled', false) && config('kinetix.billing.auto_routes', false)) {
            $this->routes(BillingRoutes::register(...));
        }
    }

    /**
     * Register the optional export history: the team-scoped list, cancel and
     * retry, and the run download the notification links to (not team
     * prefixed, as it is built inside the queued job).
     */
    protected function registerExportHistory(): void
    {
        if (! config('kinetix.exports.history.enabled', false)) {
            return;
        }

        if (! Gate::has('viewAnyKinetixExportRuns')) {
            Gate::define('viewAnyKinetixExportRuns', static fn ($user = null): bool => false);
        }

        $this->routes(function (): void {
            $prefix     = config('kinetix.route_prefix', '_kinetix');
            $middleware = $this->moduleMiddleware('exports');

            if (config('kinetix.teams', false)) {
                $prefix = KinetixTeams::routePrefix($prefix);
            }

            KinetixTeams::routes($middleware)->prefix("{$prefix}")->group(function () {
                Route::get('export-runs', [ExportRunController::class, 'index'])->name('kinetix.export-runs.index');
                Route::post('export-runs/{run}/cancel', [ExportRunController::class, 'cancel'])->name('kinetix.export-runs.cancel');
                Route::post('export-runs/{run}/retry', [ExportRunController::class, 'retry'])
                    ->middleware(KinetixThrottle::middleware('kinetix-exports'))
                    ->name('kinetix.export-runs.retry');
            });

            Route::middleware($this->moduleMiddleware('exports', teamRouted: false))
                ->prefix((string) config('kinetix.route_prefix', '_kinetix'))
                ->group(function () {
                    Route::get('export-runs/{run}/download', [ExportRunController::class, 'download'])
                        ->name('kinetix.export-runs.download');
                });
        });
    }

    /**
     * Put Kinetix's maintenance commands on the app's scheduler (they run when
     * it runs `schedule:run`), each while its module is on. Off with
     * `kinetix.schedule.enabled`; see {@see KinetixSchedule}.
     */
    protected function scheduleTasks(): void
    {
        if (! $this->app->runningInConsole() || ! config('kinetix.schedule.enabled', true)) {
            return;
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            KinetixSchedule::register($schedule);
        });
    }

    /**
     * Register the export download endpoint.
     *
     * Registered without the team prefix so the signed download URL can be built
     * from a queued job that has no team route context. Access is guarded by the
     * signed token plus the configured middleware.
     */
    /**
     * Register the export endpoints. Deliberately NOT nested under the
     * `{current_team}` segment: both URLs are built server-side and
     * token-signed (`ExportAction` signs the exporter; the download link is
     * generated inside queued jobs, which have no team route context), so a
     * team-prefixed download URL could never be constructed reliably. Team
     * scoping of the exported data belongs to the exporter's own query.
     */
    protected function registerExportRoutes(): void
    {
        $prefix     = config('kinetix.route_prefix', '_kinetix');
        $middleware = $this->moduleMiddleware('exports', teamRouted: false);

        // Deliberately NOT team-prefixed, unlike every other module: the
        // download URL is generated inside queued jobs (ExportProcessor,
        // GdprExportJob) where there is no request to resolve a
        // `{current_team}` segment from — requiring the parameter would throw
        // UrlGenerationException. Authorization is the signed token: `start`
        // binds the request to the token's team claim (membership-checked),
        // and the export query runs in the job, so an exporter that needs the
        // tenant captures `KinetixTeams::currentTeamKey()` at dispatch time.
        Route::middleware($middleware)
            ->prefix("{$prefix}/exports")
            ->group(function () {
                Route::post('start', [ExportController::class, 'start'])
                    ->middleware(KinetixThrottle::middleware('kinetix-exports'))
                    ->name('kinetix.exports.start');

                Route::get('download', [ExportController::class, 'download'])
                    ->name('kinetix.exports.download');
            });
    }

    /**
     * Register the team switcher's search endpoint (when the switcher is
     * on). Not team-prefixed: its URL travels in the shared payload, and it
     * only ever searches the user's own teams.
     */
    protected function registerTeamSwitcherRoutes(): void
    {
        if (! config('kinetix.team_switcher.enabled', false)) {
            return;
        }

        $prefix = config('kinetix.route_prefix', '_kinetix');

        Route::middleware([...$this->moduleMiddleware('team_switcher', teamRouted: false), KinetixThrottle::middleware('kinetix-team-search')])
            ->get("{$prefix}/team-switcher/teams", [TeamSwitcherController::class, 'search'])
            ->name('kinetix.team-switcher.search');
    }

    /**
     * The no-team page `kinetix.team-required` sends to by default. Only with
     * teams on: without teams nobody can be in "no team".
     */
    protected function registerNoTeamRoutes(): void
    {
        if (! config('kinetix.teams', false)) {
            return;
        }

        $prefix = config('kinetix.route_prefix', '_kinetix');

        Route::middleware($this->moduleMiddleware('no_team', teamRouted: false))
            ->get("{$prefix}/no-team", [NoTeamController::class, 'show'])
            ->name(NoTeamDestination::ROUTE);
    }

    /**
     * Validate the application environment constraints.
     */
    protected function validateEnvironment(): void
    {
        // 1. PHP 8.3+ validation
        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            throw new \RuntimeException('Kinetix requires PHP 8.3 or superior.');
        }

        // 2. Front-end environment validations. Development-time only: this reads
        // and JSON-decodes package.json, so running it on every production request
        // is both wasted I/O and a way to hard-fail a deploy whose box happens to
        // carry a trimmed package.json. `kinetix:doctor` covers the same ground on
        // demand, in any environment.
        if (! $this->app->environment(['local', 'testing'])) {
            return;
        }

        if (! $this->app->runningInConsole() || $this->app->runningUnitTests()) {
            $packageJsonPath = base_path('package.json');

            if (file_exists($packageJsonPath)) {
                $packageJson  = json_decode(file_get_contents($packageJsonPath), true);
                $dependencies = array_merge(
                    $packageJson['dependencies']    ?? [],
                    $packageJson['devDependencies'] ?? []
                );

                // Inertia & Vue 3 validation
                if (! isset($dependencies['vue']) || ! isset($dependencies['@inertiajs/vue3'])) {
                    throw new \RuntimeException('Kinetix requires Vue 3 and Inertia 3 to be installed in your project.');
                }

                // Shadcn / Reka-UI / Radix-Vue check
                $hasShadcn = file_exists(base_path('components.json'))
                    || isset($dependencies['reka-ui'])
                    || isset($dependencies['radix-vue']);

                if (! $hasShadcn) {
                    throw new \RuntimeException('Kinetix requires Shadcn Vue / Reka UI configuration in your project.');
                }
            }
        }
    }
}
