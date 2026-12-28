<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaliConnectionEndedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $otherName  The person who ended the connection.
     */
    public function __construct(
        public string $otherName,
        public bool $recipientIsWali
    ) {}

    /**
     * Losing or leaving a guardian is always emailed, whatever the member's email preferences are.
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
            ->subject('Your guardian connection has ended - Global Nikkah')
            ->greeting("Assalamu Alaikum, {$notifiable->name}!")
            ->line($this->summary())
            ->line($this->effect())
            ->action($this->recipientIsWali ? 'Open guardian dashboard' : 'Link another guardian', $this->url())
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
            'type' => 'wali_connection_ended',
            'title' => 'Guardian connection ended',
            'message' => $this->summary().' '.$this->effect(),
            'icon' => '🛡️',
            'action_url' => $this->url(),
        ];
    }

    private function summary(): string
    {
        return $this->recipientIsWali
            ? "{$this->otherName} removed you as their guardian."
            : "{$this->otherName} is no longer your guardian.";
    }

    private function effect(): string
    {
        return $this->recipientIsWali
            ? 'You can no longer see their conversations or answer requests for them.'
            : 'They can no longer see your conversations. Requests that need a guardian will wait until you link another one.';
    }

    private function url(): string
    {
        return $this->recipientIsWali ? route('wali.dashboard') : route('wali.link');
    }
}
