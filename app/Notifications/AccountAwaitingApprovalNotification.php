<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to every administrator able to approve a new self-registration.
 */
class AccountAwaitingApprovalNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly User $applicant)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('users.pending');
        $unit = $this->applicant->assignmentLabel();
        $role = $this->applicant->role->label();
        $title = $this->applicant->title;

        if (app()->getLocale() === 'en') {
            $mail = (new MailMessage)
                ->subject('New account awaiting approval — KMT')
                ->greeting('Hello '.$notifiable->name.',')
                ->line($this->applicant->name.' ('.$this->applicant->email.') has registered and is waiting for approval.')
                ->line('Requested role: '.$role)
                ->line('Requested unit: '.$unit);

            if ($title) {
                $mail->line('Title: '.$title);
            }

            return $mail
                ->action('Review request', $url)
                ->line('Until you approve it, this person cannot sign in.')
                ->salutation("Regards,\nMennonite Church Tanzania (KMT)");
        }

        $mail = (new MailMessage)
            ->subject('Ombi jipya la akaunti linasubiri idhini — KMT')
            ->greeting('Habari '.$notifiable->name.',')
            ->line($this->applicant->name.' ('.$this->applicant->email.') amejisajili na anasubiri idhini yako.')
            ->line('Jukumu analoomba: '.$role)
            ->line('Kitengo: '.$unit);

        if ($title) {
            $mail->line('Cheo: '.$title);
        }

        return $mail
            ->action('Angalia ombi', $url)
            ->line('Hataweza kuingia kwenye mfumo mpaka utakapoidhinisha.')
            ->salutation("Asante,\nKanisa la Mennonite Tanzania (KMT)");
    }
}
