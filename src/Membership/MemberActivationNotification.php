<?php

declare(strict_types=1);

namespace Happones\Kinetix\Membership;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

/**
 * The single-use, expiring activation link sent to a provisioned member. The URL
 * is a Laravel temporary signed route, so there is no bespoke token to store or
 * leak — validity is the signature plus the provision's `Pending` status.
 *
 * ## Sending it over something other than mail
 *
 * `via()` returns whatever channel the caller asked for, so the same
 * notification can go out by SMS. What Kinetix deliberately does NOT do is pick
 * an SMS provider: Vonage, Twilio and the local gateways each define their own
 * channel and their own message object, they are mutually incompatible, and the
 * right one is a business decision about coverage and price in your country.
 *
 * So Kinetix ships `toMail()` and the message TEXT, and your channel's method
 * is a few lines in a subclass pointed at by
 * `membership.activation_notification`:
 *
 *     class SmsActivation extends MemberActivationNotification
 *     {
 *         public function toVonage(object $notifiable): VonageMessage
 *         {
 *             return (new VonageMessage)->content($this->smsContent());
 *         }
 *     }
 *
 * A channel whose `to…()` method is missing is caught before anything is sent —
 * the link is handed back to the admin instead, never silently dropped.
 *
 * ## Someone who already has an account
 *
 * The same notification tells an existing account it was invited (sign in to
 * accept) or added to a team: `$kind` says which, and `$teamName` names the
 * team. An override of `toMail()` or `smsContent()` should read `$kind` too.
 */
class MemberActivationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $activationUrl,
        public MemberProvision $provision,
        /** The notification channel this instance goes out on. */
        public string $channel = 'mail',
    ) {}

    /**
     * What this message says: set a password, sign in to accept, or "you were
     * added". Set by Kinetix after building the notification.
     */
    public MemberNotificationKind $kind = MemberNotificationKind::Activation;

    /**
     * The team the person joins; null without teams (the app's name is used).
     */
    public ?string $teamName = null;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [$this->channel];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app  = (string) config('app.name', 'Kinetix');
        $team = $this->teamName ?? $app;

        return match ($this->kind) {
            MemberNotificationKind::Invitation => (new MailMessage)
                ->subject(__('kinetix.member_invitation_subject', ['team' => $team]))
                ->line(__('kinetix.member_invitation_intro', ['team' => $team, 'app' => $app]))
                ->action(__('kinetix.member_invitation_button'), $this->activationUrl)
                ->line(__('kinetix.member_activation_expiry')),
            MemberNotificationKind::Added => (new MailMessage)
                ->subject(__('kinetix.member_added_subject', ['team' => $team]))
                ->line(__('kinetix.member_added_intro', ['team' => $team, 'app' => $app]))
                ->action(__('kinetix.member_added_button', ['team' => $team]), $this->activationUrl),
            default => (new MailMessage)
                ->subject($this->activationText('subject'))
                ->line($this->activationText('intro'))
                ->action(__('kinetix.member_activation_button'), $this->activationUrl)
                ->line(__('kinetix.member_activation_expiry')),
        };
    }

    /**
     * The activation message as one line of plain text, for whichever SMS
     * channel you use to wrap in its own message object.
     *
     * Kept deliberately short: a signed URL is already long, and every
     * character before it pushes the message towards a second (billable)
     * segment.
     */
    public function smsContent(): string
    {
        $app = (string) config('app.name', 'Kinetix');

        $key = match ($this->kind) {
            MemberNotificationKind::Invitation => 'kinetix.member_invitation_sms',
            MemberNotificationKind::Added      => 'kinetix.member_added_sms',
            default                            => null,
        };

        return $key === null ? $this->activationText('sms') : __($key, [
            'app'  => $app,
            'team' => $this->teamName ?? $app,
            'url'  => $this->activationUrl,
        ]);
    }

    /**
     * A new account's text (`subject`, `intro` or `sms`), naming the team that
     * invites when there is one: a message that asks for a password and
     * doesn't say who sent it reads like phishing. An app that hasn't
     * re-published its translations keeps the text it has.
     */
    private function activationText(string $part): string
    {
        $withTeam = "kinetix.member_activation_team_{$part}";
        $key      = $this->teamName !== null && Lang::hasForLocale($withTeam)
            ? $withTeam
            : "kinetix.member_activation_{$part}";

        return __($key, [
            'app'  => (string) config('app.name', 'Kinetix'),
            'team' => $this->teamName,
            'url'  => $this->activationUrl,
        ]);
    }
}
