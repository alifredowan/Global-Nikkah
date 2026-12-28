<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Only the reason is passed in, so nothing about who reported the member can reach them.
     */
    public function __construct(
        public string $reason
    ) {}

    /**
     * A warning about the account is always emailed, whatever the member's email preferences are.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('A warning about your account - Global Nikkah')
            ->greeting("Assalamu Alaikum, {$notifiable->name}!")
            ->line('A moderator reviewed your account and gave you a warning.')
            ->line($this->reasonText())
            ->line('Your account is still open. If this happens again, we may suspend it.')
            ->action('Read the safety rules', route('safety'))
            ->line('If you think this is a mistake, contact us: '.route('contact'))
            ->salutation('Warm regards, The Global Nikkah Team');
    }

    /**
     * Get array representation for database notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'account_warning',
            'title' => 'You have received a warning',
            'message' => $this->reasonText().' If this happens again, we may suspend your account.',
            'icon' => '⚠️',
            'action_url' => route('safety'),
        ];
    }

    private function reasonText(): string
    {
        return Report::WARNING_MESSAGES[$this->reason] ?? Report::WARNING_MESSAGES['other'];
    }
}
