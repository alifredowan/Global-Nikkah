<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Marriage;
use App\Models\PhotoAccessGrant;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\NikahMilestoneNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MarriageCompletionService
{
    /**
     * Initiate a marriage confirmation request between two seekers.
     */
    public function initiate(User $initiator, int $spouseId, ?string $marriageDate = null, ?string $notes = null): Marriage
    {
        if ($initiator->id === $spouseId) {
            throw new InvalidArgumentException('You cannot initiate marriage with yourself.');
        }

        $spouse = User::findOrFail($spouseId);

        if ($initiator->gender && $spouse->gender && $initiator->gender === $spouse->gender) {
            throw new InvalidArgumentException('Marriage milestone must be between opposite gender candidates.');
        }

        if ($initiator->isMarried()) {
            throw new InvalidArgumentException('Your account is already marked as married.');
        }

        if ($spouse->isMarried()) {
            throw new InvalidArgumentException('The selected candidate account is already marked as married.');
        }

        if (! $spouse->is_active || ! $this->haveMutualInterest($initiator, $spouse)) {
            throw new InvalidArgumentException('You can only record a Nikah with someone you are matched with here.');
        }

        // Determine Groom and Bride based on gender
        $groomId = $initiator->gender === 'male' ? $initiator->id : $spouse->id;
        $brideId = $initiator->gender === 'female' ? $initiator->id : $spouse->id;

        $existing = Marriage::where('groom_id', $groomId)
            ->where('bride_id', $brideId)
            ->first();

        if ($existing && $existing->isConfirmed()) {
            throw new InvalidArgumentException('This marriage milestone has already been confirmed.');
        }

        $normalizedDate = now()->toDateString();
        if ($marriageDate) {
            try {
                $normalizedDate = str_contains($marriageDate, '/')
                    ? Carbon::createFromFormat('d/m/Y', $marriageDate)->toDateString()
                    : Carbon::parse($marriageDate)->toDateString();
            } catch (\Throwable) {
                $normalizedDate = now()->toDateString();
            }
        }

        $marriage = Marriage::updateOrCreate(
            ['groom_id' => $groomId, 'bride_id' => $brideId],
            [
                'initiated_by_user_id' => $initiator->id,
                'status' => 'pending_confirmation',
                'marriage_date' => $normalizedDate,
                'confirmation_notes' => $notes,
            ]
        );

        AuditLog::record($initiator->id, 'nikah_initiated', 'Marriage', $marriage->id, [
            'groom_id' => $groomId,
            'bride_id' => $brideId,
        ]);

        $spouse->notify(new NikahMilestoneNotification($marriage, 'initiated'));

        return $marriage;
    }

    /**
     * Confirm a marriage, executing full post-nikah transitions for both IDs.
     */
    public function confirm(Marriage $marriage, User $confirmer): void
    {
        if ($marriage->status === 'confirmed') {
            return;
        }

        if ($marriage->status !== 'pending_confirmation') {
            throw new InvalidArgumentException('This Nikah request is no longer open.');
        }

        // The person who asked cannot also answer, and neither can a guardian who only stands for them.
        if ($confirmer->id === $marriage->initiated_by_user_id) {
            throw new InvalidArgumentException('Your spouse or their guardian needs to confirm this Nikah.');
        }

        $respondentId = $marriage->initiated_by_user_id === $marriage->groom_id ? $marriage->bride_id : $marriage->groom_id;
        $isSpouse = $confirmer->id === $respondentId;
        $isWali = false;
        if (! $isSpouse && $confirmer->isWali()) {
            $isWali = $confirmer->waliLinksAsWali()
                ->where('seeker_user_id', $respondentId)
                ->where('status', 'active')
                ->exists();
        }

        if (! $isSpouse && ! $isWali && ! $confirmer->isAdmin()) {
            throw new InvalidArgumentException('You are not authorized to confirm this marriage.');
        }

        if ($marriage->groom->isMarried() || $marriage->bride->isMarried()) {
            throw new InvalidArgumentException('One of these accounts is already marked as married.');
        }

        DB::transaction(function () use ($marriage, $confirmer) {
            $groom = $marriage->groom;
            $bride = $marriage->bride;

            // 1. Mark Marriage as Confirmed
            $marriage->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
            ]);

            // 2. Transition Marital Status for Both IDs to Married
            $groom->update(['marital_status' => 'married']);
            $bride->update(['marital_status' => 'married']);

            // 3. Mark active subscriptions as completed_nikah
            Subscription::whereIn('user_id', [$groom->id, $bride->id])
                ->where('status', 'active')
                ->update(['status' => 'completed_nikah']);

            // 4. Auto-Close all OTHER pending/accepted interests with third parties
            Interest::where(function ($q) use ($groom, $bride) {
                $q->where(function ($sub) use ($groom, $bride) {
                    $sub->where('sender_id', $groom->id)->where('recipient_id', '!=', $bride->id);
                })->orWhere(function ($sub) use ($groom, $bride) {
                    $sub->where('recipient_id', $groom->id)->where('sender_id', '!=', $bride->id);
                })->orWhere(function ($sub) use ($groom, $bride) {
                    $sub->where('sender_id', $bride->id)->where('recipient_id', '!=', $groom->id);
                })->orWhere(function ($sub) use ($groom, $bride) {
                    $sub->where('recipient_id', $bride->id)->where('sender_id', '!=', $groom->id);
                });
            })->whereIn('status', ['pending', 'accepted'])
                ->update(['status' => 'closed_married']);

            // 5. Lock third-party conversations to read-only (keeping couple conversation active)
            $coupleInterest = Interest::where(function ($q) use ($groom, $bride) {
                $q->where('sender_id', $groom->id)->where('recipient_id', $bride->id);
            })->orWhere(function ($q) use ($groom, $bride) {
                $q->where('sender_id', $bride->id)->where('recipient_id', $groom->id);
            })->first();

            $coupleConversationId = $coupleInterest?->conversation?->id;

            $thirdPartyConversations = Conversation::whereHas('participants', function ($q) use ($groom, $bride) {
                $q->whereIn('user_id', [$groom->id, $bride->id]);
            });

            if ($coupleConversationId) {
                $thirdPartyConversations->where('id', '!=', $coupleConversationId);
            }

            $thirdPartyConversations->update([
                'status' => 'locked',
                'locked_reason' => 'candidate_married',
            ]);

            // 6. Revoke third-party photo grants
            $groomProfileId = $groom->profile?->id;
            $brideProfileId = $bride->profile?->id;

            $profileIds = array_filter([$groomProfileId, $brideProfileId]);
            if (! empty($profileIds)) {
                PhotoAccessGrant::whereIn('profile_id', $profileIds)
                    ->whereNotIn('granted_to_user_id', [$groom->id, $bride->id])
                    ->update(['status' => 'revoked']);
            }

            PhotoAccessGrant::whereIn('granted_to_user_id', [$groom->id, $bride->id])
                ->whereNotIn('profile_id', $profileIds)
                ->update(['status' => 'revoked']);

            // 7. Record Audit Log
            AuditLog::record($confirmer->id, 'nikah_confirmed', 'Marriage', $marriage->id, [
                'groom_id' => $groom->id,
                'bride_id' => $bride->id,
            ]);
        });

        // Notify both spouses of confirmation
        $marriage->groom->notify(new NikahMilestoneNotification($marriage, 'confirmed'));
        $marriage->bride->notify(new NikahMilestoneNotification($marriage, 'confirmed'));
    }

    /**
     * Decline a pending marriage confirmation.
     */
    public function decline(Marriage $marriage, User $decliner): void
    {
        $isSpouse = ($decliner->id === $marriage->groom_id || $decliner->id === $marriage->bride_id);
        $isWali = false;
        if (! $isSpouse && $decliner->isWali()) {
            $isWali = $decliner->waliLinksAsWali()
                ->whereIn('seeker_user_id', [$marriage->groom_id, $marriage->bride_id])
                ->where('status', 'active')
                ->exists();
        }

        if (! $isSpouse && ! $isWali && ! $decliner->isAdmin()) {
            throw new InvalidArgumentException('You are not authorized to decline this marriage.');
        }

        if ($marriage->status !== 'pending_confirmation') {
            throw new InvalidArgumentException('This Nikah request is no longer open.');
        }

        $marriage->update(['status' => 'declined']);

        AuditLog::record($decliner->id, 'nikah_declined', 'Marriage', $marriage->id);

        $spouse = $marriage->spouseOf($decliner);
        $spouse?->notify(new NikahMilestoneNotification($marriage, 'declined'));
    }

    private function haveMutualInterest(User $first, User $second): bool
    {
        return Interest::where('status', 'accepted')
            ->whereNotIn('wali_approval_status', ['pending', 'rejected'])
            ->where(fn ($query) => $query
                ->where(fn ($sent) => $sent->where('sender_id', $first->id)->where('recipient_id', $second->id))
                ->orWhere(fn ($received) => $received->where('sender_id', $second->id)->where('recipient_id', $first->id)))
            ->exists();
    }

    /**
     * Submit or update a couple's Barakah Success Story.
     */
    public function submitStory(Marriage $marriage, User $user, string $title, string $body, bool $isPublic = true): void
    {
        if ($user->id !== $marriage->groom_id && $user->id !== $marriage->bride_id) {
            throw new InvalidArgumentException('Only the married couple can share their Barakah story.');
        }

        $marriage->update([
            'story_title' => $title,
            'story_body' => $body,
            'story_is_public' => $isPublic,
        ]);

        AuditLog::record($user->id, 'nikah_story_submitted', 'Marriage', $marriage->id);
    }
}
