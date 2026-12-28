<?php

namespace App\Notifications;

use App\Models\Photo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PhotoReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string|null  $rejectionReason  A key of Photo::REJECTION_REASONS, or null when the photo was approved.
     */
    public function __construct(
        public ?string $rejectionReason = null
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->rejectionReason && $notifiable->allowsNotification('email_notifications')
            ? ['mail', 'database']
            : ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Please change one of your photos - Global Nikkah')
            ->greeting("Assalamu Alaikum, {$notifiable->name}!")
            ->line('We checked a photo on your profile and could not approve it.')
            ->line($this->reasonText())
            ->line('Other members cannot see this photo. You can delete it and add a new one.')
            ->action('Change my photo', route('profile.show'))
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
            'type' => 'photo_reviewed',
            'title' => $this->rejectionReason ? 'Please change one of your photos' : 'Your photo is approved',
            'message' => $this->rejectionReason
                ? $this->reasonText().' Other members cannot see it.'
                : 'It now shows on your profile, blurred until you both agree.',
            'icon' => '📷',
            'action_url' => route('profile.show'),
        ];
    }

    private function reasonText(): string
    {
        return Photo::REJECTION_REASONS[$this->rejectionReason] ?? Photo::REJECTION_REASONS['other'];
    }
}
