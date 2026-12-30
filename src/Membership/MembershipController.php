<?php

declare(strict_types=1);

namespace Happones\Kinetix\Membership;

use Happones\Kinetix\Activity\KinetixActivity;
use Happones\Kinetix\Credentials\KinetixIdentity;
use Happones\Kinetix\Credentials\KinetixPasswords;
use Happones\Kinetix\Data\MemberProvisionData;
use Happones\Kinetix\Membership\Events\MemberActivated;
use Happones\Kinetix\Membership\Events\MemberProvisioned;
use Happones\Kinetix\Membership\Events\MemberUpdated;
use Happones\Kinetix\Permissions\AssignableRoles;
use Happones\Kinetix\Permissions\RoleLabels;
use Happones\Kinetix\Permissions\SuperAdmin;
use Happones\Kinetix\Permissions\TakeoverGuard;
use Happones\Kinetix\Support\ConfigCallback;
use Happones\Kinetix\Support\HostKeys;
use Happones\Kinetix\Support\KinetixTeams;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Admin-provisioned membership: an admin adds an email + role, the person
 * activates by setting a password. Unlike the starter-kit invitation flow, no
 * personal team is created and the role is a dynamic Kinetix role drawn from a
 * curated allow-list — so a provisioner can never escalate someone to `admin`.
 *
 * Management endpoints are gated by `members.*` abilities; activation is public
 * but protected by a temporary signed URL. All ids are resolved by route-parameter
 * name so the optional `{current_team}` prefix can't shift positional arguments.
 *
 * ## Two axes, both defaulting to today's behavior
 *
 * `membership.provisioning` — **`activation`** creates no User until the person
 * sets their own password; **`direct`** creates it immediately with a temporary
 * credential. Direct trades the "no password-less accounts pile up" invariant
 * for working with no delivery channel at all, which is the whole point when
 * your staff have no email address.
 *
 * `membership.delivery` — **`mail`** sends the activation link; **`manual`**
 * sends nothing and hands the credential back to the admin ONCE, to pass on in
 * person.
 *
 * `membership.identifier` — which field identifies the member (`email`,
 * `username` or `phone`); see the Credentials module.
 */
class MembershipController
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('members.viewAny');

        $teamId = $this->teamId($request);

        $provisions = MemberProvision::query()
            ->when($teamId !== null, fn ($query) => $query->where('team_id', $teamId))
            ->when($teamId === null, fn ($query) => $query->whereNull('team_id'))
            ->latest()
            ->get()
            ->map(static fn (MemberProvision $provision): MemberProvisionData => MemberProvisionData::fromModel($provision))
            ->values();

        $assignable = $this->assignableRoles($teamId);
        $fields     = KinetixMembership::fields();
        $canInvite  = Gate::allows('members.provision');

        return response()->json([
            'provisions'       => $provisions,
            'assignable_roles' => $assignable,
            // What the UI needs to explain itself: how big each role is, which
            // field identifies a member, which roles are never handed out here
            // (super-admin is the team owner's), and which actions this viewer
            // may take — so it hides a button instead of answering it with 403.
            'roles'            => $this->roleDetails($assignable, $teamId),
            'identifier_field' => $this->identifierField(),
            'reserved_roles'   => SuperAdmin::protectedRoles(),
            'can'              => [
                'provision'   => $canInvite,
                'update'      => Gate::allows('members.update'),
                'revoke'      => Gate::allows('members.revoke'),
                'credentials' => Gate::allows('members.credentials'),
            ],
            'has_fields' => $fields !== null,
            // The provisioning form of the host's custom member fields, for
            // whoever may provision; each member's values are fetched on edit.
            'fields_form' => $fields !== null && $canInvite
                ? MemberFieldsForm::build($fields, $this->fieldsContext(MemberFieldsOperation::Provision, $teamId, $request->user()))->toArray()
                : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('members.provision');

        $field  = $this->identifierField();
        $teamId = $this->teamId($request);
        $custom = KinetixMembership::fields();

        $validator = Validator::make($request->all(), [
            $field => $this->identifierRules($field),
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string'],
            ...($custom !== null ? ['fields' => ['nullable', 'array']] : []),
        ]);

        $errors = $validator->fails() ? $validator->errors() : new MessageBag;
        $state  = [];

        if ($custom !== null && ! $errors->has('fields')) {
            $form = MemberFieldsForm::build($custom, $this->fieldsContext(MemberFieldsOperation::Provision, $teamId, $request->user()));

            [$state, $fieldErrors] = MemberFieldsForm::validate($form, $this->submittedFields($request));

            $errors->merge($fieldErrors);
        }

        $this->throwIfAny($errors);

        $validated  = $validator->validated();
        $identifier = KinetixIdentity::normalize($field, (string) $validated[$field]);

        $this->assertAssignable($validated['role'], $teamId);

        // Someone who is already in this team is changed from their row (role,
        // credential, remove), never re-provisioned: resetting the row to
        // pending would drop its user, and with it the revoke that removes
        // their role. The provisioner sees the team's members anyway.
        //
        // A REVOKED row still holds the user it once had, but that person is
        // no longer a member: inviting them again is allowed, and their
        // account goes through `membership.existing_users` below like any
        // other existing account.
        $existing = MemberProvision::query()
            ->when($teamId !== null, fn ($query) => $query->where('team_id', $teamId))
            ->when($teamId === null, fn ($query) => $query->whereNull('team_id'))
            ->where($field, $identifier)
            ->first();

        abort_if(
            $existing?->status === MemberProvisionStatus::Active,
            422,
            __('kinetix.members_already_member'),
        );

        // Someone who already has an account on the platform (another team's
        // owner, a consultant) is never given a second one, nor a password:
        // `membership.existing_users` says whether they accept by signing in,
        // are added at once, or are refused.
        $account = $this->existingAccount($field, $identifier);

        abort_if(
            $account !== null && $teamId !== null && KinetixTeams::userBelongsTo($account, $teamId),
            422,
            __('kinetix.members_already_member'),
        );

        abort_if(
            $account !== null && $this->existingUsersPolicy() === 'reject',
            422,
            __('kinetix.members_existing_account'),
        );

        $policy    = $account === null ? null : $this->existingUsersPolicy();
        $attaching = $policy  === 'attach';
        $direct    = $policy  === null && $this->isDirect();

        // One transaction: a host callback that throws while the account is
        // being created leaves no User and no provision behind.
        [$provision, $credential] = DB::transaction(function () use ($request, $validated, $field, $identifier, $teamId, $custom, $state, $account, $attaching, $direct): array {
            // `updateOrCreate` on purpose: a repeat invitation (pending or
            // revoked) on a known identifier refreshes it instead of adding a
            // second row. The `fields` column is only written when custom
            // fields are configured: it may not exist otherwise.
            $provision = MemberProvision::updateOrCreate(
                ['team_id' => $teamId, $field => $identifier],
                [
                    'role'         => $validated['role'],
                    'name'         => $validated['name'] ?? null,
                    'invited_by'   => $request->user()?->getKey(),
                    'user_id'      => null,
                    'status'       => MemberProvisionStatus::Pending,
                    'activated_at' => null,
                    'expires_at'   => now()->addHours($this->expiryHours()),
                    ...($custom !== null ? ['fields' => $state] : []),
                ],
            );

            if ($attaching) {
                $this->joinTeam($account, $provision, $custom !== null ? $state : null, MemberFieldsOperation::Provision, $request->user(), [
                    'expires_at' => null,
                ]);

                return [$provision, null];
            }

            return [
                $provision,
                $direct ? $this->provisionDirectly($provision, $request, $custom !== null ? $state : null) : null,
            ];
        });

        // The notification is sent outside the transaction: a rollback can
        // no longer leave a link out in the world.
        if ($attaching) {
            $this->notifyAdded($provision, $account);
        } elseif (! $direct) {
            $credential = $this->issueActivation($provision);
        }

        MemberProvisioned::dispatch($provision, $request->user(), $state);

        $user = match (true) {
            $attaching => $account,
            $direct    => $this->resolveUser($provision->user_id),
            default    => null,
        };

        if ($user !== null) {
            MemberActivated::dispatch($provision, $user, $state, true);
        }

        return response()->json(
            $this->payload($provision, $credential),
            201,
        );
    }

    /**
     * Re-issue the credential for a member — a new temporary password, or a new
     * signed activation link. It is always REGENERATED, never retrieved: the
     * old one is unreadable by design, which is what "shown once" means.
     *
     * Behind its own ability: seeing a credential that lets you become someone
     * else is a bigger privilege than adding them to the directory.
     */
    public function credential(Request $request): JsonResponse
    {
        Gate::authorize('members.credentials');

        $provision = $this->findProvision($request);

        abort_if(
            $provision->status === MemberProvisionStatus::Revoked,
            422,
            __('kinetix.members_revoked'),
        );

        if ($provision->user_id !== null) {
            $this->assertMayTakeOver($request, $this->resolveUser($provision->user_id));
        }

        $credential = $provision->user_id !== null
            ? $this->issueTemporaryPassword($provision, $request)
            : $this->issueActivation($provision, force: true);

        return response()->json($this->payload($provision, $credential));
    }

    /**
     * A temporary password lets its issuer sign in as the member, so it is a
     * takeover like impersonation ({@see TakeoverGuard}): refused for a
     * super-admin, a member of a team the actor isn't in, an owner of a team
     * the actor doesn't own, or a member holding a protected permission
     * (`membership.protected_permissions`) the actor lacks.
     */
    protected function assertMayTakeOver(Request $request, ?Model $target): void
    {
        $actor = $request->user();

        if ($target === null || ! $actor instanceof Authenticatable || ! $target instanceof Authenticatable) {
            return;
        }

        $protected = config('kinetix.membership.protected_permissions', ['roles.manage']);

        abort_unless(
            TakeoverGuard::allows($actor, $target, is_array($protected) ? $protected : []),
            403,
            __('kinetix.members_credential_forbidden'),
        );
    }

    public function resend(Request $request): JsonResponse
    {
        Gate::authorize('members.provision');

        $provision = $this->findProvision($request);

        // Resend only makes sense for a pending (possibly expired) provision.
        // Resurrecting an ACTIVE one would mint an activation link whose
        // submit creates a duplicate user; a REVOKED member must be
        // re-provisioned deliberately, not revived by a resend.
        //
        // A member provisioned DIRECTLY is active from the start, so there is
        // no link to resend — what they need is a new temporary password, which
        // is a bigger privilege and lives on its own endpoint.
        abort_if(
            $provision->status === MemberProvisionStatus::Active,
            422,
            $provision->user_id !== null
                ? 'This member already has an account; issue a new credential instead.'
                : 'This member is already active.',
        );
        abort_if($provision->status === MemberProvisionStatus::Revoked, 422, __('kinetix.members_revoked'));

        $provision->update([
            'status'     => MemberProvisionStatus::Pending,
            'expires_at' => now()->addHours($this->expiryHours()),
        ]);

        $this->sendActivationLink($provision);

        return response()->json(MemberProvisionData::fromModel($provision));
    }

    /**
     * The edit form of the host's custom member fields, filled with the
     * member's current values: the stored ones while pending, the host's
     * `values()` once active.
     */
    public function fields(Request $request): JsonResponse
    {
        Gate::authorize('members.update');

        $provision = $this->findProvision($request);
        $custom    = KinetixMembership::fields();

        abort_if($custom === null, 404);
        abort_if($provision->status === MemberProvisionStatus::Revoked, 422, __('kinetix.members_revoked'));

        $user    = $provision->user_id !== null ? $this->resolveUser($provision->user_id) : null;
        $context = $this->fieldsContext(MemberFieldsOperation::Edit, $provision->team_id, $request->user(), $provision, $user);
        $values  = MemberFieldsForm::currentValues($custom, $provision, $user, $context);

        return response()->json([
            'form' => MemberFieldsForm::build($custom, $context, $values)->toArray(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        Gate::authorize('members.update');

        $provision = $this->findProvision($request);

        // A revoked member keeps their user_id for the audit trail, so a role
        // change here would silently RE-GRANT them a role. Re-provision instead.
        abort_if($provision->status === MemberProvisionStatus::Revoked, 422, __('kinetix.members_revoked'));

        $custom     = KinetixMembership::fields();
        $withFields = $custom !== null && $request->has('fields');
        $validator  = Validator::make($request->all(), [
            'role' => ['required', 'string'],
            ...($withFields ? ['fields' => ['nullable', 'array']] : []),
        ]);
        $errors   = $validator->fails() ? $validator->errors() : new MessageBag;
        $user     = $provision->user_id !== null ? $this->resolveUser($provision->user_id) : null;
        $context  = null;
        $state    = [];
        $previous = [];

        if ($custom !== null && $withFields && ! $errors->has('fields')) {
            $context  = $this->fieldsContext(MemberFieldsOperation::Edit, $provision->team_id, $request->user(), $provision, $user);
            $previous = MemberFieldsForm::currentValues($custom, $provision, $user, $context);

            $form = MemberFieldsForm::build($custom, $context, $previous);

            [$state, $fieldErrors] = MemberFieldsForm::validate($form, $this->submittedFields($request));

            // What this actor cannot see keeps its value: the state `apply()`
            // gets and the JSON stored are the full set, not just what was shown.
            if ($fieldErrors->isEmpty()) {
                $state = MemberFieldsForm::merge($form, $previous, $state);
            }

            $errors->merge($fieldErrors);
        }

        $this->throwIfAny($errors);

        $role         = $validator->validated()['role'];
        $previousRole = $provision->role;
        $roleChanged  = $role !== $previousRole;

        // Only a CHANGED role is checked against the allow-list: saving a
        // member's details must not fail because their current role has since
        // left it.
        if ($roleChanged) {
            $this->assertAssignable($role, $provision->team_id);
        }

        DB::transaction(function () use ($provision, $user, $roleChanged, $role, $previousRole, $custom, $state, $context): void {
            if ($roleChanged) {
                $provision->update(['role' => $role]);

                if ($user !== null) {
                    KinetixMembership::syncRole($user, $provision, from: $previousRole, to: $role);
                }
            }

            // The context only exists when fields were submitted and validated.
            if ($custom === null || $context === null) {
                return;
            }

            if ($provision->status === MemberProvisionStatus::Active && $user !== null) {
                $this->withTeam($provision->team_id, static function () use ($custom, $user, $provision, $state, $context): void {
                    $custom->apply($user, $provision, $state, $context);
                });

                return;
            }

            $provision->update(['fields' => $state]);
        });

        $fieldsChanged = $withFields && MemberFieldsForm::normalize($previous) !== MemberFieldsForm::normalize($state);

        if ($roleChanged || $fieldsChanged) {
            MemberUpdated::dispatch(
                $provision,
                $request->user(),
                $previousRole,
                $role,
                $previous,
                $withFields ? $state : null,
            );
        }

        return response()->json(MemberProvisionData::fromModel($provision));
    }

    public function destroy(Request $request): JsonResponse
    {
        Gate::authorize('members.revoke');

        KinetixMembership::revoke($this->findProvision($request), $request->user());

        return response()->json(['status' => 'success']);
    }

    /**
     * Public set-password page. Reachable only through a valid signed URL; the
     * provision must still be pending and unexpired.
     */
    public function showActivation(Request $request): InertiaResponse
    {
        $provision = $this->pendingProvisionOrFail($request);
        $account   = $this->existingAccountFor($provision);
        $viewer    = $request->user();
        $signedIn  = $account !== null && $viewer instanceof Model && $this->accountMatches($viewer, $provision);

        // Signing in brings them back here to accept.
        if ($account !== null && ! $signedIn && $request->hasSession()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return Inertia::render(
            (string) config('kinetix.membership.activation_view', 'Kinetix/MemberActivation'),
            [
                // `identifier` is whichever field carries it; `email` stays for
                // apps whose published page still reads that prop.
                'identifier' => $provision->identifier(),
                'email'      => $provision->email,
                'action'     => $request->fullUrl(),
                // Who is inviting them: a set-password page that names no
                // business reads like any phishing form.
                'team' => $this->teamName($provision),
                // The name typed at invitation, as the field's starting value.
                // Never `name`: apps share theirs under it, and a page prop wins.
                'memberName' => $provision->name,
                // An account already uses this identifier: the page asks them
                // to sign in to accept instead of setting a password.
                'existingAccount' => $account !== null,
                'signedIn'        => $signedIn,
                // Who is signed in instead, so the page can say so.
                'signedInAs' => $account !== null && ! $signedIn && $viewer instanceof Model
                    ? $this->shownIdentifier($viewer, $provision)
                    : null,
                'loginUrl'  => $account !== null && Route::has('login') ? route('login') : null,
                'logoutUrl' => $account !== null && Route::has('logout') ? route('logout') : null,
            ],
        );
    }

    /**
     * The name of the team a provision joins, when the app's Team model has
     * one. Null without teams, or when it can't be read.
     */
    protected function teamName(MemberProvision $provision): ?string
    {
        $name = $this->provisionTeam($provision)?->getAttribute('name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * The team a provision joins, when the app has a Team model. Null without
     * teams, or when the team is gone.
     */
    protected function provisionTeam(MemberProvision $provision): ?Model
    {
        $model = $provision->team_id !== null ? HostKeys::teamModel() : null;

        if ($model === null) {
            return null;
        }

        $team = $model::query()->find($provision->team_id);

        return $team instanceof Model ? $team : null;
    }

    /**
     * Where a member lands once activated, per
     * `kinetix.membership.redirect_after`: a callable array given
     * ($user, MemberProvision) and returning a URL, a route name (its team
     * parameter filled with the provision's team), or a URL path.
     */
    protected function redirectAfterActivation(mixed $user, MemberProvision $provision): string
    {
        $setting  = config('kinetix.membership.redirect_after', '/');
        $callback = ConfigCallback::resolve($setting);

        if ($callback !== null) {
            $url = $callback($user, $provision);

            return is_string($url) && $url !== '' ? $url : '/';
        }

        if (! is_string($setting) || $setting === '') {
            return '/';
        }

        $route = Route::getRoutes()->getByName($setting);

        if ($route === null) {
            return $setting;
        }

        try {
            return route($setting, $this->teamRouteParameters($route, $provision));
        } catch (UrlGenerationException $e) {
            // A route needing more than the team (or a team the provision
            // lacks): the member is signed in already, so land them home.
            report($e);

            return '/';
        }
    }

    /**
     * The provision's team for each team parameter the route carries.
     *
     * @return array<string, mixed>
     */
    protected function teamRouteParameters(RoutingRoute $route, MemberProvision $provision): array
    {
        if ($provision->team_id === null) {
            return [];
        }

        $key        = $this->provisionTeam($provision)?->getRouteKey() ?? $provision->team_id;
        $parameters = [];

        foreach (array_intersect(KinetixTeams::teamParametersOf($route), $route->parameterNames()) as $name) {
            $parameters[$name] = $key;
        }

        return $parameters;
    }

    /**
     * Complete activation: create the host's User, attach to the team (via the
     * optional host callback), assign the Kinetix role and sign the person in.
     */
    public function activate(Request $request): RedirectResponse
    {
        $provision = $this->pendingProvisionOrFail($request);

        // An account with this identifier exists (it may have been created
        // after the invitation): it accepts by signing in, never by getting a
        // second account.
        if ($this->existingAccountFor($provision) !== null) {
            return $this->acceptWithAccount($request, $provision);
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        // Re-check the allow-list at activation time, in case config changed
        // between provisioning and the person clicking the link. The activation
        // route carries no `{current_team}` segment, so the allow-list is
        // resolved against the team the provision was created for.
        $this->assertAssignable($provision->role, $provision->team_id, forActor: false);

        $userModel = $this->userModel();
        $custom    = KinetixMembership::fields();

        // One transaction: when the host's callback or `apply()` throws, no
        // User is left behind and the invitation stays pending, so the person
        // can try again.
        try {
            [$user, $stored] = $this->activateNewAccount($provision, $validated, $userModel, $custom, $this->openedFromMailbox($request));
        } catch (UniqueConstraintViolationException $e) {
            // The account was created while this form was open: back to the
            // page, which now asks them to sign in.
            if ($this->existingAccountFor($provision) === null) {
                throw $e;
            }

            return redirect()->to($request->fullUrl());
        }

        if ($user instanceof Authenticatable) {
            Auth::login($user);
        }

        $this->announceVerified($user);

        MemberActivated::dispatch($provision, $user, $stored, false);

        return redirect()->intended($this->redirectAfterActivation($user, $provision));
    }

    /**
     * Create the member's account and join them to the team, in one
     * transaction.
     *
     * @param  array<string, mixed>                     $validated
     * @param  class-string<Model>                      $userModel
     * @param  bool                                     $verifiesEmail the link was opened from the member's mailbox
     * @return array{0: Model, 1: array<string, mixed>}
     */
    protected function activateNewAccount(MemberProvision $provision, array $validated, string $userModel, ?MemberFields $custom, bool $verifiesEmail = false): array
    {
        return DB::transaction(function () use ($provision, $validated, $userModel, $custom, $verifiesEmail): array {
            // Re-read under a row lock: of two concurrent activations of the
            // same link only the first finds it pending.
            $locked = MemberProvision::query()->whereKey($provision->getKey())->lockForUpdate()->first();

            abort_unless($locked !== null && $locked->isPending(), 410, 'This activation link is no longer valid.');

            $provision->setRawAttributes($locked->getAttributes(), true);

            $stored = $custom !== null ? ($provision->fields ?? []) : [];

            /** @var Model $user */
            $user = $userModel::create([
                ...$this->identifierAttributes($provision),
                'name'     => $validated['name'],
                'password' => Hash::make($validated['password']),
            ]);

            $this->joinTeam($user, $provision, $custom !== null ? $stored : null, MemberFieldsOperation::Activation, null, [
                'name' => $validated['name'],
            ]);

            if ($verifiesEmail) {
                $this->markEmailVerified($user, $provision);
            }

            return [$user, $stored];
        });
    }

    /**
     * An existing account accepts its invitation: signed in as the account
     * that owns the invited identifier (and only that one), it joins the team
     * with the invited role. No account is created and no password changes.
     */
    protected function acceptWithAccount(Request $request, MemberProvision $provision): RedirectResponse
    {
        $user = $request->user();

        // Not signed in, or signed in as someone else: the page explains.
        if (! $user instanceof Model || ! $this->accountMatches($user, $provision)) {
            return redirect()->to($request->fullUrl());
        }

        $this->assertAssignable($provision->role, $provision->team_id, forActor: false);

        $custom = KinetixMembership::fields();

        $verifiesEmail = $this->openedFromMailbox($request);

        $stored = DB::transaction(function () use ($provision, $user, $custom, $verifiesEmail): array {
            $locked = MemberProvision::query()->whereKey($provision->getKey())->lockForUpdate()->first();

            abort_unless($locked !== null && $locked->isPending(), 410, 'This activation link is no longer valid.');

            $provision->setRawAttributes($locked->getAttributes(), true);

            $stored = $custom !== null ? ($provision->fields ?? []) : [];
            $name   = $user->getAttribute('name');

            $this->joinTeam($user, $provision, $custom !== null ? $stored : null, MemberFieldsOperation::Activation, null, [
                'name' => is_string($name) && $name !== '' ? $name : $provision->name,
            ]);

            if ($verifiesEmail) {
                $this->markEmailVerified($user, $provision);
            }

            return $stored;
        });

        $this->announceVerified($user);

        MemberActivated::dispatch($provision, $user, $stored, false);

        // Signing in to get here sent them back to this page; don't land on
        // it again now that the invitation is used.
        $intended = $request->hasSession() ? $request->session()->pull('url.intended') : null;

        if (is_string($intended) && Str::before($intended, '?') !== $request->url()) {
            return redirect()->to($intended);
        }

        return redirect()->to($this->redirectAfterActivation($user, $provision));
    }

    /**
     * Join a user to the provision's team: the host's `attach_member`
     * callback, the role, the custom fields' `apply()`, and the provision
     * marked active. Shared by every way in (activation, direct provisioning,
     * an existing account accepting or being added). Callers run it inside a
     * transaction.
     *
     * @param array<string, mixed>|null $fields     the custom member fields; null when none are configured
     * @param array<string, mixed>      $attributes more provision columns to write
     */
    protected function joinTeam(
        Model $user,
        MemberProvision $provision,
        ?array $fields,
        MemberFieldsOperation $operation,
        ?Authenticatable $actor,
        array $attributes = [],
    ): void {
        // Kinetix never touches the host's team pivot; the host attaches the
        // user to its team here if it tracks team membership itself.
        $attach = ConfigCallback::resolve(config('kinetix.membership.attach_member'));

        if ($attach !== null) {
            $attach($user, $provision);
            KinetixTeams::forgetCurrentTeam();
        }

        KinetixMembership::syncRole($user, $provision, from: null, to: $provision->role);

        $custom = $fields !== null ? KinetixMembership::fields() : null;

        if ($custom !== null) {
            $context = $this->fieldsContext($operation, $provision->team_id, $actor, $provision, $user);

            $this->withTeam($provision->team_id, static function () use ($custom, $user, $provision, $fields, $context): void {
                $custom->apply($user, $provision, $fields, $context);
            });
        }

        $provision->update([
            'status'       => MemberProvisionStatus::Active,
            'activated_at' => now(),
            'user_id'      => $user->getKey(),
            ...$attributes,
            ...($custom !== null ? ['fields' => null] : []),
        ]);
    }

    /**
     * Roles a provisioner is allowed to assign. The security boundary for the
     * "members never become admin" guarantee.
     *
     * `null` (the default) follows the Roles screen: the team's roles plus
     * global ones ({@see AssignableRoles}) when the permissions module is on,
     * else the legacy `editor`/`viewer` pair. A static array covers a fixed
     * catalog; a closure or the class-string of an invokable class
     * (config:cache-safe) receives the team key the provision belongs to.
     *
     * Whatever the source, the protected roles (super-admin by default) are
     * removed: that role belongs to the team owner and is never handed out
     * through membership, even by a host list that names it. So are roles that
     * carry a platform-level permission (`users.impersonate`), unless the
     * acting user is a super-admin: such a role crosses the tenant boundary,
     * and a team owner (who passes `members.update` through the owner bypass)
     * must not be able to hand it out.
     *
     * `$forActor` is false only where no actor of the provisioning is in the
     * request (activation): the provisioner was checked when the role was
     * chosen.
     *
     * @return array<int, string>
     */
    protected function assignableRoles(int|string|null $teamId = null, bool $forActor = true): array
    {
        $reserved = SuperAdmin::protectedRoles();

        $roles = array_values(array_filter(
            array_keys($this->roleCatalog($teamId)),
            static fn (string $role): bool => $role !== '' && ! in_array($role, $reserved, true),
        ));

        return $forActor ? $this->withoutPlatformRoles($roles, $teamId) : $roles;
    }

    /**
     * Drop the roles carrying a platform-level permission, for anyone but a
     * super-admin. Name-based and in one query, so it also covers a static or
     * app-computed allow-list naming a Roles-screen role.
     *
     * @param  array<int, string> $roles
     * @return array<int, string>
     */
    protected function withoutPlatformRoles(array $roles, int|string|null $teamId): array
    {
        if ($roles === [] || ! $this->followsRolesScreen() || SuperAdmin::check(auth()->user())) {
            return $roles;
        }

        // Role tables not migrated yet: no stored role can carry anything.
        // Any other failure propagates — this is a security filter, so it never
        // answers "nothing to remove" because a query broke.
        foreach (['roles', 'permissions', 'role_has_permissions'] as $table) {
            if (! Schema::hasTable((string) config("permission.table_names.{$table}", $table))) {
                return $roles;
            }
        }

        return array_values(array_diff($roles, AssignableRoles::platformRoleNames($teamId)));
    }

    /**
     * The allow-list as configured, before the protected roles are removed:
     * role name → the label and description the app gave it, if any.
     *
     * Entries may be names, role models, or — for roles that come from the
     * app's own logic rather than the Roles screen —
     * `['name' => 'cashier', 'label' => 'Cashier', 'description' => '…']`.
     *
     * @return array<string, array{label: string|null, description: string|null}>
     */
    protected function roleCatalog(int|string|null $teamId): array
    {
        $catalog = [];

        foreach ($this->configuredRoles($teamId) as $entry) {
            $name = match (true) {
                $entry instanceof Model => (string) $entry->getAttribute('name'),
                is_array($entry)        => (string) ($entry['name'] ?? ''),
                default                 => (string) $entry,
            };

            if ($name === '' || isset($catalog[$name])) {
                continue;
            }

            $catalog[$name] = [
                'label'       => is_array($entry) && filled($entry['label'] ?? null) ? (string) $entry['label'] : null,
                'description' => is_array($entry) && filled($entry['description'] ?? null) ? (string) $entry['description'] : null,
            ];
        }

        return $catalog;
    }

    /**
     * The raw allow-list entries.
     *
     * @return array<int, mixed>
     */
    protected function configuredRoles(int|string|null $teamId): array
    {
        $configured = config('kinetix.membership.assignable_roles');

        if ($configured === null) {
            return $this->followsRolesScreen()
                ? AssignableRoles::names($teamId)
                : ['editor', 'viewer'];
        }

        // A `[Class::class, 'method']` pair resolves to a callback; any other
        // array is the static allow-list itself.
        $callback = ConfigCallback::resolve($configured);

        if ($callback !== null) {
            $configured = $callback($teamId);
        }

        // A Collection keeps its models (`toArray()` would flatten them to
        // attribute arrays), so both a `pluck('name')` and a `Role` collection
        // are accepted.
        if ($configured instanceof Enumerable) {
            $configured = $configured->all();
        } elseif ($configured instanceof Arrayable) {
            $configured = $configured->toArray();
        }

        return array_values((array) $configured);
    }

    /**
     * Whether the default allow-list can read the Roles screen's catalog.
     */
    protected function followsRolesScreen(): bool
    {
        return (bool) config('kinetix.permissions.enabled', false)
            && class_exists((string) config('permission.models.role', Role::class));
    }

    /**
     * Each assignable role with what the picker can say about it: the app's
     * own label/description when it gave one, and — for Roles-screen roles —
     * how many permissions it grants and whether it is global (shared by
     * every team). Counts are null for a role that isn't a Roles-screen row:
     * an app-defined role, or any role once `membership.assign_role` hands
     * assignment to the app.
     *
     * @param  array<int, string>                                                                                                 $names
     * @return array<int, array{name: string, label: string|null, description: string|null, permissions: int|null, global: bool}>
     */
    protected function roleDetails(array $names, int|string|null $teamId): array
    {
        $rows    = [];
        $catalog = $this->roleCatalog($teamId);

        if ($names !== []
            && $this->followsRolesScreen()
            && ConfigCallback::resolve(config('kinetix.membership.assign_role')) === null) {
            try {
                $teamsKey = (string) (config('permission.column_names.team_foreign_key') ?? 'team_id');
                $teams    = (bool) config('permission.teams', false);

                foreach (AssignableRoles::query($teamId)->whereIn('name', $names)->withCount('permissions')->get() as $role) {
                    $name = (string) $role->getAttribute('name');

                    // A team's own role shadows a global one of the same name.
                    if (isset($rows[$name]) && $rows[$name]['global'] === false) {
                        continue;
                    }

                    $rows[$name] = [
                        'name'        => $name,
                        'permissions' => (int) $role->getAttribute('permissions_count'),
                        'global'      => $teams && $role->getAttribute($teamsKey) === null,
                    ];
                }
            } catch (Throwable) {
                // Role tables not migrated yet: fall through to bare names.
            }
        }

        return array_map(
            static fn (string $name): array => [
                'name'        => $name,
                'label'       => $catalog[$name]['label']       ?? RoleLabels::label($name, $teamId),
                'description' => $catalog[$name]['description'] ?? null,
                'permissions' => $rows[$name]['permissions']    ?? null,
                'global'      => $rows[$name]['global']         ?? false,
            ],
            $names,
        );
    }

    protected function assertAssignable(string $role, int|string|null $teamId = null, bool $forActor = true): void
    {
        abort_unless(in_array($role, $this->assignableRoles($teamId, $forActor), true), 422, 'Role is not assignable.');
    }

    protected function teamId(Request $request): int|string|null
    {
        if (! KinetixTeams::enabledFor('membership')) {
            return null;
        }

        // Translates a slug/uuid route segment to the team's primary key and
        // verifies the user's membership (404 otherwise).
        return KinetixTeams::currentTeamKey($request);
    }

    protected function expiryHours(): int
    {
        return (int) config('kinetix.membership.activation_expiry', 72);
    }

    /**
     * Resolve a provision for the ADMIN endpoints, constrained to the team the
     * request is scoped to — exactly like index(). Without this, an admin of one
     * team could update, resend or revoke another team's invitation by id, and
     * `resend` in particular would hand them an activation link for it.
     */
    protected function findProvision(Request $request): MemberProvision
    {
        $teamId = $this->teamId($request);

        return MemberProvision::query()
            ->when($teamId !== null, fn ($query) => $query->where('team_id', $teamId))
            ->when($teamId === null, fn ($query) => $query->whereNull('team_id'))
            ->whereKey($request->route('provision'))
            ->firstOrFail();
    }

    protected function pendingProvisionOrFail(Request $request): MemberProvision
    {
        $provision = MemberProvision::findOrFail($request->route('provision'));

        abort_unless($provision->isPending(), 410, 'This activation link is no longer valid.');
        abort_if($provision->isExpired(), 410, 'This activation link has expired.');

        return $provision;
    }

    /**
     * @return class-string<Model>
     */
    protected function userModel(): string
    {
        return (string) config('kinetix.membership.user_model', 'App\\Models\\User');
    }

    protected function resolveUser(int|string|null $id): ?Model
    {
        return KinetixMembership::user($id);
    }

    /**
     * Run a callback with spatie's team id pinned to the provision's team.
     */
    protected function withTeam(int|string|null $teamId, callable $callback): void
    {
        KinetixMembership::withTeam($teamId, $callback);
    }

    // -----------------------------------------------------------------
    // Custom member fields
    // -----------------------------------------------------------------

    protected function fieldsContext(
        MemberFieldsOperation $operation,
        int|string|null $teamId,
        ?Authenticatable $actor,
        ?MemberProvision $provision = null,
        ?Model $user = null,
    ): MemberFieldsContext {
        return new MemberFieldsContext($operation, $teamId, $actor, $provision, $user);
    }

    /**
     * The `fields` object of the request; anything else is no submission.
     *
     * @return array<string, mixed>
     */
    protected function submittedFields(Request $request): array
    {
        $fields = $request->input('fields', []);

        return is_array($fields) ? $fields : [];
    }

    /**
     * One 422 for every error found (the request's own and the fields').
     */
    protected function throwIfAny(MessageBag $errors): void
    {
        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->messages());
        }
    }

    // -----------------------------------------------------------------
    // Provisioning modes
    // -----------------------------------------------------------------

    protected function isDirect(): bool
    {
        return config('kinetix.membership.provisioning', 'activation') === 'direct';
    }

    protected function deliversManually(): bool
    {
        return config('kinetix.membership.delivery', 'mail') === 'manual';
    }

    /**
     * The field a member is provisioned with. Constrained to what the
     * Credentials module actually accepts, so a provision can never be created
     * under an identifier nobody could then sign in with.
     */
    protected function identifierField(): string
    {
        $field = (string) config('kinetix.membership.identifier', 'email');

        return KinetixIdentity::accepts($field) ? $field : 'email';
    }

    /**
     * @return array<int, mixed>
     */
    protected function identifierRules(string $field): array
    {
        return match ($field) {
            'email'    => ['required', 'email'],
            'username' => ['required', 'string', 'max:32', 'regex:'.KinetixIdentity::resolver()->usernamePattern()],
            'phone'    => ['required', 'string', 'max:20'],
            default    => ['required', 'string'],
        };
    }

    /**
     * `direct`: create the host User now with a temporary credential, attach it
     * to the team and assign the role — the whole of activation, done by the
     * admin, because there is nobody to send a link to.
     *
     * `$fields` is the validated custom member fields (null when none are
     * configured): handed to the host's `apply()` before the member is marked
     * active. Callers run this inside a transaction.
     *
     * @param array<string, mixed>|null $fields
     */
    protected function provisionDirectly(MemberProvision $provision, Request $request, ?array $fields = null): MemberCredential
    {
        $userModel = $this->userModel();

        /** @var Model $user */
        $user = $userModel::create([
            ...$this->identifierAttributes($provision),
            'name' => $provision->name ?? $provision->identifier(),
            // Replaced immediately below; a User is never persisted with a
            // password anyone could guess, not even for one statement.
            'password' => Hash::make(Str::random(40)),
        ]);

        $credential = $this->issueTemporaryPassword($provision, $request, $user);

        $this->joinTeam($user, $provision, $fields, MemberFieldsOperation::Provision, $request->user(), [
            'expires_at' => null,
        ]);

        return $credential;
    }

    /**
     * Every identifier the provision carries, to copy onto the new user.
     *
     * Shared by both provisioning paths on purpose. When `activate()` hardcoded
     * `email`, a member provisioned by username activated into an account with
     * NO identifier at all — created, given a role, and unable to ever sign in.
     * One helper means the two paths cannot drift like that again.
     *
     * @return array<string, string>
     */
    protected function identifierAttributes(MemberProvision $provision): array
    {
        $attributes = [];

        foreach (['email', 'username', 'phone'] as $field) {
            $value = $provision->getAttribute($field);

            if (filled($value)) {
                $attributes[$field] = (string) $value;
            }
        }

        return $attributes;
    }

    /**
     * A temporary password for an already-existing user, audited.
     */
    protected function issueTemporaryPassword(
        MemberProvision $provision,
        Request $request,
        ?Model $user = null,
    ): MemberCredential {
        $user ??= $this->resolveUser($provision->user_id);

        abort_if($user === null, 422, __('kinetix.members_account_missing'));

        $plain = KinetixPasswords::issueTemporary($user);

        // Handing someone a credential that lets you become them is a
        // privileged, organization-shaping act — it belongs in the audit trail
        // with who did it. The credential itself is never recorded.
        $this->audit('member.credential.issued', $provision, $request, [
            'type' => 'password',
        ]);

        return MemberCredential::password($plain, KinetixPasswords::temporaryExpiresAt($user));
    }

    /**
     * `activation`: mint the signed link, and either send it or hand it back.
     *
     * @param bool $force re-mint and return it even when delivery would send
     */
    protected function issueActivation(MemberProvision $provision, bool $force = false): ?MemberCredential
    {
        $expiresAt = $provision->expires_at ?? now()->addHours($this->expiryHours());

        $url = URL::temporarySignedRoute(
            'kinetix.membership.activate.show',
            $expiresAt,
            ['provision' => $provision->getKey()],
        );

        $channel = $this->deliveryChannel();
        $route   = $this->notificationRoute($provision, $channel);

        // Handed over instead of sent. Four reasons, all ending the same way:
        // the admin asked for something to pass on, delivery is manual, this
        // member has no address on the delivery channel, or the notification
        // cannot speak that channel. An activation link that silently goes
        // nowhere is the one outcome worth ruling out.
        if ($force
            || $channel === 'manual'
            || $route   === null
            || ! $this->canSendOn($channel, $url, $provision)) {
            return MemberCredential::link($url, $expiresAt);
        }

        $kind = $this->existingAccountFor($provision) !== null
            ? MemberNotificationKind::Invitation
            : MemberNotificationKind::Activation;

        // A link that went to the member's mailbox, and only that one, says
        // so in its signed query: opening it proves they own the address.
        // The copy handed to an admin carries no such mark.
        if ($channel === 'mail') {
            $url = URL::temporarySignedRoute(
                'kinetix.membership.activate.show',
                $expiresAt,
                ['provision' => $provision->getKey(), 'via' => 'mail'],
            );
        }

        Notification::route($channel, $route)
            ->notify($this->notificationOf($kind, $url, $provision, $channel));

        return null;
    }

    /**
     * Tell an existing account it was added to the team, with a link to the
     * app. Nothing to hand back when it can't be sent: they sign in as usual.
     */
    protected function notifyAdded(MemberProvision $provision, Model $user): void
    {
        $channel = $this->deliveryChannel();
        $route   = $this->notificationRoute($provision, $channel);

        if ($channel === 'manual' || $route === null) {
            return;
        }

        $url = url($this->redirectAfterActivation($user, $provision));

        if (! $this->canSendOn($channel, $url, $provision)) {
            return;
        }

        Notification::route($channel, $route)
            ->notify($this->notificationOf(MemberNotificationKind::Added, $url, $provision, $channel));
    }

    /**
     * The app's notification ({@see activationNotification()}), told what to
     * say and which team it is about.
     */
    protected function notificationOf(
        MemberNotificationKind $kind,
        string $url,
        MemberProvision $provision,
        string $channel,
    ): MemberActivationNotification {
        $notification = $this->activationNotification($url, $provision, $channel);

        $notification->kind     = $kind;
        $notification->teamName = $this->teamName($provision);

        return $notification;
    }

    /**
     * `mail` (default), `sms`, or `manual` for "send nothing".
     */
    protected function deliveryChannel(): string
    {
        $delivery = (string) config('kinetix.membership.delivery', 'mail');

        if ($delivery === 'manual') {
            return 'manual';
        }

        // SMS has no single channel name — Vonage, Twilio and the local
        // gateways each register their own, and which one is right is a
        // business decision about coverage and price. Kinetix routes over
        // whatever you name.
        return $delivery === 'sms'
            ? (string) config('kinetix.membership.sms_channel', 'vonage')
            : 'mail';
    }

    /**
     * Where an activation notification can be delivered on a channel, or null
     * when this member has no address there.
     */
    protected function notificationRoute(MemberProvision $provision, ?string $channel = null): ?string
    {
        $channel ??= $this->deliveryChannel();

        $value = $channel === 'mail' ? $provision->email : $provision->phone;

        return filled($value) ? (string) $value : null;
    }

    /**
     * Whether the notification actually implements the channel's message
     * method (`toVonage()`, `toTwilio()`, …).
     *
     * Laravel resolves that method by name at send time, so a mismatch throws
     * inside a queued job — where nobody sees it and the member never gets
     * their link. Checking first turns that into a link the admin can pass on.
     */
    protected function canSendOn(string $channel, string $url, MemberProvision $provision): bool
    {
        if ($channel === 'mail') {
            return true;
        }

        $notification = $this->activationNotification($url, $provision, $channel);

        return method_exists($notification, 'to'.Str::studly(class_basename($channel)));
    }

    /**
     * The notification to send. Replaceable, because an SMS channel needs a
     * message object only its own package defines.
     */
    protected function activationNotification(
        string $url,
        MemberProvision $provision,
        string $channel,
    ): MemberActivationNotification {
        /** @var class-string<MemberActivationNotification> $class */
        $class = config('kinetix.membership.activation_notification') ?: MemberActivationNotification::class;

        return new $class($url, $provision, $channel);
    }

    /**
     * Kept for backwards compatibility: `resend()` and any host override still
     * call this name.
     */
    protected function sendActivationLink(MemberProvision $provision): void
    {
        $this->issueActivation($provision);
    }

    /**
     * @param array<string, mixed> $properties
     */
    protected function audit(string $event, MemberProvision $provision, Request $request, array $properties = []): void
    {
        if (! config('kinetix.activity.enabled', false)) {
            return;
        }

        KinetixActivity::log($event, $provision, $properties, $request->user());
    }

    /**
     * Whether this activation link was the one sent to the member's mailbox
     * (`via=mail`, covered by the signature the route checks).
     */
    protected function openedFromMailbox(Request $request): bool
    {
        return $request->query('via') === 'mail' && $request->hasValidSignature();
    }

    /**
     * Users whose email this request verified, for the `Verified` event once
     * the transaction has committed.
     *
     * @var array<int, Model>
     */
    protected array $verifiedUsers = [];

    /**
     * Mark the member's email verified: they opened a link that only reached
     * that mailbox. Only for an app that verifies emails (`MustVerifyEmail`),
     * only for the address the invitation was sent to, and only once.
     */
    protected function markEmailVerified(Model $user, MemberProvision $provision): void
    {
        if (! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail() || blank($provision->email)) {
            return;
        }

        if (KinetixIdentity::normalize('email', (string) $user->getEmailForVerification()) !== KinetixIdentity::normalize('email', (string) $provision->email)) {
            return;
        }

        $user->markEmailAsVerified();

        $this->verifiedUsers[] = $user;
    }

    protected function announceVerified(Model $user): void
    {
        foreach ($this->verifiedUsers as $verified) {
            if ($verified === $user && $user instanceof MustVerifyEmail) {
                event(new Verified($user));
            }
        }

        $this->verifiedUsers = [];
    }

    /**
     * `membership.existing_users`: `invite` (default), `attach` or `reject`.
     */
    protected function existingUsersPolicy(): string
    {
        $policy = config('kinetix.membership.existing_users', 'invite');

        return in_array($policy, ['invite', 'attach', 'reject'], true) ? $policy : 'invite';
    }

    /**
     * The account that already uses this identifier, if any, matched the way
     * sign-in matches it (normalized; a phone in any of its written forms).
     */
    protected function existingAccount(string $field, ?string $value): ?Model
    {
        $model = $this->userModel();

        if (blank($value) || ! class_exists($model)) {
            return null;
        }

        $query = $model::query();

        if ($field === 'phone') {
            $candidates = KinetixIdentity::resolver()->phoneLookupCandidates($value);

            if ($candidates === []) {
                return null;
            }

            $query->whereIn($field, $candidates);
        } else {
            $query->where($field, KinetixIdentity::normalize($field, $value));
        }

        $user = $query->first();

        return $user instanceof Model ? $user : null;
    }

    /**
     * The account that already uses any identifier the provision carries.
     */
    protected function existingAccountFor(MemberProvision $provision): ?Model
    {
        foreach ($this->identifierAttributes($provision) as $field => $value) {
            $account = $this->existingAccount($field, $value);

            if ($account !== null) {
                return $account;
            }
        }

        return null;
    }

    /**
     * Whether this user owns an identifier the provision was made for.
     */
    protected function accountMatches(Model $user, MemberProvision $provision): bool
    {
        foreach ($this->identifierAttributes($provision) as $field => $value) {
            $own = $user->getAttribute($field);

            if (! is_string($own) || $own === '') {
                continue;
            }

            if (KinetixIdentity::normalize($field, $own) === KinetixIdentity::normalize($field, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How a signed-in user is shown on the activation page: by the field the
     * provision uses, so the person sees which account they are in.
     */
    protected function shownIdentifier(Model $user, MemberProvision $provision): ?string
    {
        foreach (array_keys($this->identifierAttributes($provision)) as $field) {
            $own = $user->getAttribute($field);

            if (is_string($own) && $own !== '') {
                return $own;
            }
        }

        return null;
    }

    /**
     * The provision, plus the credential when there is one to show — which is
     * only ever the response that created it.
     *
     * @return array<string, mixed>
     */
    protected function payload(MemberProvision $provision, ?MemberCredential $credential): array
    {
        $payload = MemberProvisionData::fromModel($provision)->toArray();

        if ($credential !== null) {
            $payload['credential'] = $credential->toArray();
        }

        return $payload;
    }
}
