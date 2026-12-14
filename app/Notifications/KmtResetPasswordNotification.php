<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class KmtResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        if (app()->getLocale() === 'en') {
            return (new MailMessage)
                ->subject('Reset Password — KMT')
                ->greeting('Hello '.$notifiable->name.',')
                ->line('You are receiving this email because we received a password reset request for your KMT account.')
                ->action('Reset Password', $url)
                ->line("This password reset link will expire in {$expire} minutes.")
                ->line('If you did not request a password reset, no further action is required.')
                ->salutation("Regards,\nMennonite Church Tanzania (KMT)");
        }

        return (new MailMessage)
            ->subject('Kurejesha Nenosiri — KMT')
            ->greeting('Habari '.$notifiable->name.',')
            ->line('Umepokea barua pepe hii kwa sababu tuliomba kurejesha nenosiri la akaunti yako ya KMT.')
            ->action('Rejesha Nenosiri', $url)
            ->line("Link hii ya kurejesha nenosiri itaisha muda wake baada ya dakika {$expire}.")
            ->line('Kama hukuomba kubadilisha nenosiri, tafadhali puuza ujumbe huu.')
            ->salutation("Asante,\nKanisa la Mennonite Tanzania (KMT)");
    }
}
