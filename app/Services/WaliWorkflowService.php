<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Interest;
use App\Models\User;
use App\Models\WaliLink;
use App\Notifications\InterestRespondedNotification;
use App\Notifications\WaliConnectionApprovedNotification;
use App\Notifications\WaliConnectionEndedNotification;
use App\Notifications\WaliConnectionRequestNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class WaliWorkflowService
{
    /**
     * Invite or link a Wali to a seeker profile (FR-4.3, 6.2).
     */
    public function linkWali(
        User $seeker,
        string $relationshipType,
        string $permissionLevel = 'approve_required',
        ?string $waliName = null,
        ?string $waliEmail = null,
        ?string $waliPhone = null
    ): WaliLink {
        $normalizedEmail = $waliEmail ? strtolower(trim($waliEmail)) : null;

        if (! $normalizedEmail) {
            throw new InvalidArgumentException('Guardian email address is required.');
        }

        $waliUser = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        if (! $waliUser) {
            throw new InvalidArgumentException('No account found with this email in the system. The guardian must be registered before being linked.');
        }

        if ($waliUser->id === $seeker->id) {
            throw new InvalidArgumentException('You cannot link yourself as your own Guardian (Wali).');
        }

        // An invitation that ran out is replaced by the new one.
        WaliLink::where('seeker_user_id', $seeker->id)
            ->where(fn ($query) => $query->where('wali_user_id', $waliUser->id)->orWhere('wali_email', $normalizedEmail))
            ->expired()
            ->delete();

        $link = WaliLink::create([
            'seeker_user_id' => $seeker->id,
            'wali_user_id' => $waliUser->id,
            'wali_name' => $waliName ?: $waliUser->name,
            'wali_email' => $normalizedEmail,
            'wali_phone' => $waliPhone ?: $waliUser->phone,
            'relationship_type' => $relationshipType,
            'permission_level' => $permissionLevel,
            'status' => 'pending',
            'invite_token' => bin2hex(random_bytes(24)),
        ]);

        try {
            $waliUser->notify(new WaliConnectionRequestNotification($link, $seeker));
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch Wali connection request email: '.$e->getMessage());
        }

        return $link;
    }

    /**
     * Approve a Wali link invitation (via token or direct approval).
     */
    public function approveWaliLink(WaliLink $link, ?User $waliUser = null): bool
    {
        $link->status = 'active';
        if ($waliUser) {
            $link->wali_user_id = $waliUser->id;
        }
        $link->save();

        if ($link->seeker && $link->wali_user_id) {
            $waliModel = $link->wali ?: User::find($link->wali_user_id);
            if ($waliModel) {
                $this->syncWaliToConversations($link->seeker, $waliModel);
            }
        }

        // Notify seeker via email & database
        if ($link->seeker) {
            try {
                $link->seeker->notify(new WaliConnectionApprovedNotification($link));
            } catch (\Throwable $e) {
                Log::warning('Failed to dispatch WaliConnectionApprovedNotification: '.$e->getMessage());
            }
        }

        return true;
    }

    /**
     * Decline a Wali link invitation.
     */
    public function declineWaliLink(WaliLink $link): bool
    {
        $link->status = 'declined';
        $link->save();

        return true;
    }

    /**
     * End an active connection, or withdraw an invitation that has not been answered.
     */
    public function endWaliLink(WaliLink $link, User $endedBy): void
    {
        $wasActive = $link->isActive();

        DB::transaction(function () use ($link): void {
            $link->update(['status' => 'revoked']);

            if ($link->wali_user_id) {
                $this->removeWaliFromConversations($link->seeker_user_id, $link->wali_user_id);
            }
        });

        if (! $wasActive) {
            return;
        }

        $endedBySeeker = $endedBy->id === $link->seeker_user_id;

        ($endedBySeeker ? $link->wali : $link->seeker)?->notify(
            new WaliConnectionEndedNotification($endedBy->name, recipientIsWali: $endedBySeeker)
        );
    }

    /**
     * Determine if an interest request requires Wali approval before conversation unlock.
     */
    public function requiresWaliApproval(User $recipient): bool
    {
        $activeLink = WaliLink::where('seeker_user_id', $recipient->id)
            ->where('status', 'active')
            ->whereIn('permission_level', ['approve_required', 'full_proxy'])
            ->exists();

        $profileRequirement = $recipient->profile?->wali_required ?? false;

        return $activeLink || $profileRequirement;
    }

    /**
     * Approve an interest request by Wali.
     */
    public function approveByWali(Interest $interest, User $wali): bool
    {
        // Check if wali is authorized for recipient
        $isAuthorized = WaliLink::where('seeker_user_id', $interest->recipient_id)
            ->where('wali_user_id', $wali->id)
            ->where('status', 'active')
            ->exists();

        if (! $isAuthorized && ! $wali->isAdmin()) {
            return false;
        }

        $interest->update([
            'wali_approval_status' => 'approved',
            'wali_id' => $wali->id,
        ]);

        // A full proxy answers for the seeker, so their approval is the acceptance too.
        if ($interest->status === 'pending' && $this->actsAsFullProxy($interest, $wali)) {
            $interest->update(['status' => 'accepted', 'responded_at' => now()]);
        }

        // If recipient also accepted, unlock conversation
        if ($interest->status === 'accepted') {
            $conversation = $this->createOrUnlockConversation($interest);

            $interest->load(['sender', 'recipient']);
            $sender = $interest->sender;
            $recipient = $interest->recipient;

            // Notify both seekers
            $sender->notify(new InterestRespondedNotification(
                interest: $interest,
                action: 'accepted',
                conversation: $conversation,
                targetUserId: $sender->id
            ));

            $recipient->notify(new InterestRespondedNotification(
                interest: $interest,
                action: 'accepted',
                conversation: $conversation,
                targetUserId: $recipient->id
            ));

            // Notify sender's wali if any
            $senderWali = $sender->getActiveWaliUser();
            if ($senderWali) {
                $senderWali->notify(new InterestRespondedNotification(
                    interest: $interest,
                    action: 'accepted',
                    isWali: true,
                    conversation: $conversation,
                    forSeeker: $sender,
                    targetUserId: $senderWali->id
                ));
            }
        }

        return true;
    }

    /**
     * The seeker chose a guardian who answers for them, and that guardian has not answered yet.
     */
    public function isHeldForFullProxy(Interest $interest): bool
    {
        return $interest->wali_approval_status === 'pending' && $this->actsAsFullProxy($interest);
    }

    private function actsAsFullProxy(Interest $interest, ?User $wali = null): bool
    {
        return WaliLink::where('seeker_user_id', $interest->recipient_id)
            ->where('status', 'active')
            ->where('permission_level', 'full_proxy')
            ->when($wali, fn ($query) => $query->where('wali_user_id', $wali->id))
            ->exists();
    }

    /**
     * Reject an interest request by Wali.
     */
    public function rejectByWali(Interest $interest, User $wali): bool
    {
        $isAuthorized = WaliLink::where('seeker_user_id', $interest->recipient_id)
            ->where('wali_user_id', $wali->id)
            ->where('status', 'active')
            ->exists();

        if (! $isAuthorized && ! $wali->isAdmin()) {
            return false;
        }

        $interest->update([
            'wali_approval_status' => 'rejected',
            'wali_id' => $wali->id,
            'status' => 'declined',
        ]);

        $interest->load(['sender', 'recipient']);
        $sender = $interest->sender;
        $recipient = $interest->recipient;

        // Notify sender and recipient of guardian rejection
        $sender->notify(new InterestRespondedNotification(
            interest: $interest,
            action: 'declined',
            targetUserId: $sender->id
        ));

        $recipient->notify(new InterestRespondedNotification(
            interest: $interest,
            action: 'declined',
            targetUserId: $recipient->id
        ));

        // Notify sender's wali if any
        $senderWali = $sender->getActiveWaliUser();
        if ($senderWali) {
            $senderWali->notify(new InterestRespondedNotification(
                interest: $interest,
                action: 'declined',
                isWali: true,
                forSeeker: $sender,
                targetUserId: $senderWali->id
            ));
        }

        return true;
    }

    /**
     * Create conversation between participants and add Wali as chaperone observer.
     */
    public function createOrUnlockConversation(Interest $interest): Conversation
    {
        $conversation = Conversation::firstOrCreate([
            'interest_id' => $interest->id,
        ], [
            'status' => 'active',
        ]);

        // Ensure both seekers are participants
        ConversationParticipant::firstOrCreate([
            'conversation_id' => $conversation->id,
            'user_id' => $interest->sender_id,
        ], [
            'role' => 'seeker',
        ]);

        ConversationParticipant::firstOrCreate([
            'conversation_id' => $conversation->id,
            'user_id' => $interest->recipient_id,
        ], [
            'role' => 'seeker',
        ]);

        // If recipient has an active Wali, add Wali as chaperone observer
        $recipientWaliLink = WaliLink::where('seeker_user_id', $interest->recipient_id)
            ->where('status', 'active')
            ->whereNotNull('wali_user_id')
            ->first();

        if ($recipientWaliLink && $recipientWaliLink->wali_user_id) {
            ConversationParticipant::firstOrCreate([
                'conversation_id' => $conversation->id,
                'user_id' => $recipientWaliLink->wali_user_id,
            ], [
                'role' => 'wali_chaperone',
            ]);
        }

        // If sender has an active Wali, add sender's Wali as chaperone observer too
        $senderWaliLink = WaliLink::where('seeker_user_id', $interest->sender_id)
            ->where('status', 'active')
            ->whereNotNull('wali_user_id')
            ->first();

        if ($senderWaliLink && $senderWaliLink->wali_user_id) {
            ConversationParticipant::firstOrCreate([
                'conversation_id' => $conversation->id,
                'user_id' => $senderWaliLink->wali_user_id,
            ], [
                'role' => 'wali_chaperone',
            ]);
        }

        return $conversation;
    }

    /**
     * Synchronize a Wali to all existing conversations of their ward.
     */
    public function syncWaliToConversations(User $seeker, User $wali): void
    {
        $conversations = Conversation::whereHas('participants', function ($q) use ($seeker) {
            $q->where('conversation_participants.user_id', $seeker->id);
        })->get();

        foreach ($conversations as $conversation) {
            ConversationParticipant::firstOrCreate([
                'conversation_id' => $conversation->id,
                'user_id' => $wali->id,
            ], [
                'role' => 'wali_chaperone',
            ]);
        }
    }

    /**
     * Take a former Wali out of the seeker's conversations, except those where they still guard the other side.
     */
    private function removeWaliFromConversations(int $seekerId, int $waliId): void
    {
        $remainingWardIds = WaliLink::where('wali_user_id', $waliId)->where('status', 'active')->pluck('seeker_user_id');

        ConversationParticipant::where('user_id', $waliId)
            ->where('role', 'wali_chaperone')
            ->whereIn('conversation_id', ConversationParticipant::where('user_id', $seekerId)->select('conversation_id'))
            ->whereNotIn('conversation_id', ConversationParticipant::whereIn('user_id', $remainingWardIds)->select('conversation_id'))
            ->delete();
    }

    /**
     * Ensure any active Walis of the seekers are attached as participants to the conversation.
     */
    public function ensureWaliParticipants(Conversation $conversation): void
    {
        $conversation->loadMissing('participants');
        $seekerIds = $conversation->participants
            ->filter(fn ($p) => $p->pivot->role !== 'wali_chaperone')
            ->pluck('id');

        $activeWaliLinks = WaliLink::whereIn('seeker_user_id', $seekerIds)
            ->where('status', 'active')
            ->whereNotNull('wali_user_id')
            ->get();

        foreach ($activeWaliLinks as $link) {
            ConversationParticipant::firstOrCreate([
                'conversation_id' => $conversation->id,
                'user_id' => $link->wali_user_id,
            ], [
                'role' => 'wali_chaperone',
            ]);
        }
    }

    /**
     * Auto link existing or newly registered/logged in user to pending Wali links by email.
     */
    public function autoLinkWaliUser(User $user): void
    {
        $pendingLinks = WaliLink::where('wali_email', strtolower($user->email))
            ->whereNull('wali_user_id')
            ->get();

        // Attaching the account is not consent: a pending link still waits for the guardian to accept it.
        foreach ($pendingLinks as $link) {
            $link->update(['wali_user_id' => $user->id]);

            if ($link->isActive() && $link->seeker) {
                $this->syncWaliToConversations($link->seeker, $user);
            }
        }
    }
}
