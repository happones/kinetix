<?php

declare(strict_types=1);

namespace Happones\Kinetix\Membership;

/**
 * What a membership notification tells the person.
 */
enum MemberNotificationKind: string
{
    /** A new account: follow the link to set a password. */
    case Activation = 'activation';

    /** They already have an account: sign in to accept the invitation. */
    case Invitation = 'invitation';

    /** They already have an account and were added to the team. */
    case Added = 'added';
}
