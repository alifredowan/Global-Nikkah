<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountReinstatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your account is open again - Global Nikkah')
            ->greeting("Assalamu Alaikum, {$notifiable->name}!")
            ->line('Our team has reopened your account. You can sign in with the same email address and password.')
            ->action('Sign in', route('login'))
            ->salutation('Warm regards, The Global Nikkah Team');
    }
}
