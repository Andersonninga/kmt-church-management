<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an applicant that their account was approved or rejected.
 */
class AccountApprovalDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly bool $approved,
        private readonly ?string $note = null,
    ) {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $english = app()->getLocale() === 'en';

        if ($this->approved) {
            $mail = (new MailMessage)
                ->subject($english ? 'Your KMT account is approved' : 'Akaunti yako ya KMT imeidhinishwa')
                ->greeting(($english ? 'Hello ' : 'Habari ').$notifiable->name.',')
                ->line($english
                    ? 'An administrator has approved your account. You can now sign in.'
                    : 'Msimamizi ameidhinisha akaunti yako. Sasa unaweza kuingia kwenye mfumo.')
                ->action($english ? 'Sign in' : 'Ingia kwenye mfumo', route('login'));
        } else {
            $mail = (new MailMessage)
                ->subject($english ? 'Your KMT account request was declined' : 'Ombi lako la akaunti ya KMT halikukubaliwa')
                ->greeting(($english ? 'Hello ' : 'Habari ').$notifiable->name.',')
                ->line($english
                    ? 'An administrator has declined your account request.'
                    : 'Msimamizi hakukubali ombi lako la akaunti.');
        }

        if (filled($this->note)) {
            $mail->line(($english ? 'Note from the administrator: ' : 'Maelezo ya msimamizi: ').$this->note);
        }

        return $mail->salutation($english
            ? "Regards,\nMennonite Church Tanzania (KMT)"
            : "Asante,\nKanisa la Mennonite Tanzania (KMT)");
    }
}
