<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * Determine whether the user can view the conversation and its messages.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $this->review($user, $conversation)
            || $conversation->participants()->where('users.id', $user->id)->exists();
    }

    /**
     * Staff may read a private conversation only when it was reported to them. Super admins may read any.
     */
    public function review(User $user, Conversation $conversation): bool
    {
        return $user->isSuperAdmin()
            || ($user->isModerator() && $user->hasPermission('manage_reports') && $conversation->reports()->exists());
    }

    /**
     * Determine whether the user can post a message in the conversation.
     */
    public function sendMessage(User $user, Conversation $conversation): bool
    {
        // 1. Conversation must not be locked
        if ($conversation->isLocked()) {
            return false;
        }

        // 2. User must be an active participant
        $isParticipant = $conversation->participants()->where('users.id', $user->id)->exists();
        if (! $isParticipant) {
            return false;
        }

        // 3. Neither participant has blocked the other
        $otherParticipants = $conversation->participants()->where('users.id', '!=', $user->id)->get();
        foreach ($otherParticipants as $other) {
            if ($user->hasBlockedRelationshipWith($other)) {
                return false;
            }
        }

        return true;
    }
}
