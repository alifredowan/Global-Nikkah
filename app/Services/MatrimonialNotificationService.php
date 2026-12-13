<?php

namespace App\Services;

use App\Events\MessageSentEvent;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\User;
use App\Notifications\InterestReceivedNotification;
use App\Notifications\InterestRespondedNotification;
use App\Notifications\NewChatMessageNotification;
use Illuminate\Support\Facades\Log;

/**
 * Notifies seekers and their linked guardians (Wali) about interest and chat
 * activity, so the web and API flows inform the same people in the same way.
 */
class MatrimonialNotificationService
{
    public function interestSent(Interest $interest): void
    {
        $sender = $interest->sender;
        $recipient = $interest->recipient;

        $recipient->notify(new InterestReceivedNotification(
            interest: $interest,
            isWali: false,
            targetUserId: $recipient->id
        ));

        $recipientWali = $recipient->getActiveWaliUser();
        if ($recipientWali) {
            $recipientWali->notify(new InterestReceivedNotification(
                interest: $interest,
                isWali: true,
                forSeeker: $recipient,
                targetUserId: $recipientWali->id
            ));
        }

        $senderWali = $sender->getActiveWaliUser();
        if ($senderWali) {
            $senderWali->notify(new InterestReceivedNotification(
                interest: $interest,
                isWali: true,
                forSeeker: $sender,
                isSenderWali: true,
                targetUserId: $senderWali->id
            ));
        }
    }

    /**
     * @param  'accepted'|'declined'  $action
     */
    public function interestResponded(Interest $interest, string $action, ?Conversation $conversation = null): void
    {
        $sender = $interest->sender;
        $recipient = $interest->recipient;

        $sender->notify(new InterestRespondedNotification(
            interest: $interest,
            action: $action,
            conversation: $conversation,
            targetUserId: $sender->id
        ));

        $recipientWali = $recipient->getActiveWaliUser();
        if ($recipientWali) {
            $recipientWali->notify(new InterestRespondedNotification(
                interest: $interest,
                action: $action,
                isWali: true,
                forSeeker: $recipient,
                conversation: $conversation,
                targetUserId: $recipientWali->id
            ));
        }

        $senderWali = $sender->getActiveWaliUser();
        if ($senderWali) {
            $senderWali->notify(new InterestRespondedNotification(
                interest: $interest,
                action: $action,
                isWali: true,
                forSeeker: $sender,
                conversation: $conversation,
                targetUserId: $senderWali->id
            ));
        }
    }

    /**
     * Broadcast a new chat message and notify every other participant, including chaperone Walis.
     */
    public function messageSent(Message $message, Conversation $conversation, User $sender): void
    {
        try {
            broadcast(new MessageSentEvent($message))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('Reverb message broadcast failed: '.$e->getMessage());
        }

        foreach ($conversation->participants as $participant) {
            if ($participant->id === $sender->id) {
                continue;
            }

            try {
                $participant->notify(new NewChatMessageNotification(
                    message: $message,
                    targetUserId: $participant->id,
                    isWali: $participant->pivot->role === 'wali_chaperone'
                ));
            } catch (\Throwable $e) {
                Log::warning('Chat message notification failed: '.$e->getMessage());
            }
        }
    }
}
