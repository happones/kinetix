<?php

declare(strict_types=1);

namespace Happones\Kinetix\Teams;

use Happones\Kinetix\Credentials\KinetixIdentity;
use Happones\Kinetix\Data\NoTeamInvitationData;
use Happones\Kinetix\Membership\MemberProvision;
use Happones\Kinetix\Membership\MemberProvisionStatus;
use Happones\Kinetix\Support\HostKeys;
use Happones\Kinetix\Support\KinetixTeams;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * The page for someone signed in who belongs to no team: their pending
 * invitations (to accept), "Create my team" when the app allows it, and
 * sign out. Someone who does belong to a team is sent home.
 */
class NoTeamController
{
    /** At most this many invitations are listed. */
    protected const MAX_INVITATIONS = 20;

    public function show(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof Model, 403);

        if (KinetixTeams::userHasAnyTeam($user)) {
            return redirect()->to('/');
        }

        return Inertia::render((string) config('kinetix.no_team.view', 'Kinetix/NoTeam'), [
            'account'     => $this->shownAccount($user),
            'invitations' => NoTeamInvitationData::collect($this->invitations($user), 'array'),
            'createUrl'   => $this->createUrl(),
            'logoutUrl'   => Route::has('logout') ? route('logout') : null,
        ]);
    }

    /**
     * The pending invitations to the user's own email, each with a signed
     * link to its invitation page. Only for a verified email: an account
     * that merely typed an address must not see what was sent to that
     * mailbox. Accepting still checks the signed-in account on that page.
     *
     * @return list<NoTeamInvitationData>
     */
    protected function invitations(Model $user): array
    {
        if (! config('kinetix.no_team.invitations', true) || ! config('kinetix.membership.enabled', false)) {
            return [];
        }

        $email = $user->getAttribute('email');

        if (! is_string($email) || $email === '' || ! $this->hasVerifiedEmail($user)) {
            return [];
        }

        $provisions = MemberProvision::query()
            ->where('status', MemberProvisionStatus::Pending)
            ->whereNotNull('team_id')
            ->where('email', KinetixIdentity::normalize('email', $email))
            ->where(static fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->limit(self::MAX_INVITATIONS)
            ->get();

        $names = $this->teamNames($provisions->pluck('team_id')->all());
        $hours = (int) config('kinetix.membership.activation_expiry', 72);

        return $provisions
            ->map(static fn (MemberProvision $provision): NoTeamInvitationData => new NoTeamInvitationData(
                id: $provision->getKey(),
                team: $names[(string) $provision->team_id] ?? null,
                role: (string) $provision->role,
                url: URL::temporarySignedRoute(
                    'kinetix.membership.activate.show',
                    $provision->expires_at ?? now()->addHours($hours),
                    ['provision' => $provision->getKey()],
                ),
            ))
            ->values()
            ->all();
    }

    protected function hasVerifiedEmail(Model $user): bool
    {
        if ($user instanceof MustVerifyEmail) {
            return $user->hasVerifiedEmail();
        }

        return $user->getAttribute('email_verified_at') !== null;
    }

    /**
     * Team names by key, in one query.
     *
     * @param  list<mixed>           $keys
     * @return array<string, string>
     */
    protected function teamNames(array $keys): array
    {
        $model = HostKeys::teamModel();

        if ($model === null || $keys === []) {
            return [];
        }

        $attribute = (string) config('kinetix.team_switcher.name_attribute', 'name');
        $names     = [];

        foreach ($model::query()->whereKey(array_values(array_unique($keys)))->get() as $team) {
            $name = $team->getAttribute($attribute);

            if (is_string($name) && $name !== '') {
                $names[(string) $team->getKey()] = $name;
            }
        }

        return $names;
    }

    protected function createUrl(): ?string
    {
        $route = config('kinetix.team_switcher.create_route');

        if (! config('kinetix.no_team.create', true) || ! is_string($route) || ! Route::has($route)) {
            return null;
        }

        return route($route);
    }

    /** Who is signed in, so the page can say which account has no team. */
    protected function shownAccount(Model $user): ?string
    {
        foreach (['email', 'username', 'phone', 'name'] as $attribute) {
            $value = $user->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
