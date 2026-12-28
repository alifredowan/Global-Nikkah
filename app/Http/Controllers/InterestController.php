<?php

namespace App\Http\Controllers;

use App\Http\Requests\Interest\SendInterestRequest;
use App\Models\AuditLog;
use App\Models\Interest;
use App\Models\User;
use App\Services\MatrimonialNotificationService;
use App\Services\MessageModerationService;
use App\Services\QuotaService;
use App\Services\WaliWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InterestController extends Controller
{
    public function __construct(
        protected QuotaService $quotaService,
        protected WaliWorkflowService $waliService,
        protected MatrimonialNotificationService $notificationService,
        protected MessageModerationService $moderationService
    ) {}

    public function index(): View
    {
        $user = Auth::user();

        $received = Interest::with(['sender.profile.primaryPhoto', 'conversation'])
            ->where('recipient_id', $user->id)
            ->latest()
            ->get();

        $sent = Interest::with(['recipient.profile.primaryPhoto', 'conversation'])
            ->where('sender_id', $user->id)
            ->latest()
            ->get();

        $received = $received->reject(
            fn (Interest $interest): bool => $user->hasBlockedRelationshipWith($interest->sender)
        )->values();
        $sent = $sent->reject(
            fn (Interest $interest): bool => $user->hasBlockedRelationshipWith($interest->recipient)
        )->values();

        $guardianAnswers = $user->waliLinksAsSeeker()->where('status', 'active')->where('permission_level', 'full_proxy')->exists();

        return view('interests.index', compact('received', 'sent', 'guardianAnswers'));
    }

    public function send(SendInterestRequest $request, int $recipientId): RedirectResponse
    {
        $sender = Auth::user();

        if ($sender->id === $recipientId) {
            return back()->with('error', 'You cannot send an interest request to yourself.');
        }

        $recipient = User::with('profile')->findOrFail($recipientId);

        if ($recipient->role !== 'seeker' || ! $recipient->is_active) {
            return back()->with('error', 'This user is not accepting matrimonial interest requests.');
        }

        if ($sender->hasBlockedRelationshipWith($recipient)) {
            return back()->with('error', 'This interaction is unavailable because one of the profiles has been blocked.');
        }

        if ($sender->isMarried()) {
            return back()->with('error', 'Your profile is currently marked as married. Married accounts cannot send new matrimonial proposals.');
        }

        if ($recipient->isMarried()) {
            return back()->with('error', 'This candidate has completed their Nikah through Global Nikkah and is no longer accepting new proposals.');
        }

        if ($sender->gender && $recipient->gender && $sender->gender === $recipient->gender) {
            return back()->with('error', 'Interest requests can only be sent to candidates of the opposite gender.');
        }

        // Enforce daily quota (FR-5.1)
        if (! $this->quotaService->canSendInterest($sender)) {
            return redirect()->route('subscription.pricing')->with('warning', 'You have reached your daily limit of 5 interest requests. Upgrade to Premium for unlimited requests!');
        }

        // Check if interest already exists
        $existing = Interest::where('sender_id', $sender->id)
            ->where('recipient_id', $recipient->id)
            ->first();

        if ($existing) {
            return back()->with('info', 'You have already sent an interest request to this candidate.');
        }

        $requiresWali = $this->waliService->requiresWaliApproval($recipient);

        $noteScan = $this->moderationService->scan((string) $request->input('note'));

        $interest = Interest::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'status' => 'pending',
            'wali_approval_status' => $requiresWali ? 'pending' : 'not_required',
            'message_note' => $noteScan['sanitized_body'] ?: null,
        ]);

        AuditLog::record($sender->id, 'interest_sent', 'Interest', $interest->id, ['recipient_id' => $recipient->id]);

        if ($noteScan['is_flagged']) {
            AuditLog::record($sender->id, 'interest_note_flagged', 'Interest', $interest->id, ['reason' => $noteScan['flag_reason']]);
        }

        $this->notificationService->interestSent($interest);

        $message = $requiresWali
            ? 'Interest request sent! Because this candidate has a guardian linked, communication will be chaperoned according to Islamic protocol (FR-4.3).'
            : 'Interest request sent successfully!';

        if ($noteScan['is_flagged']) {
            $message .= ' We hid part of your note, because contact details can only be shared once your families agree.';
        }

        return back()->with('success', $message);
    }

    public function respond(Request $request, int $interestId): RedirectResponse
    {
        $request->validate([
            'action' => ['required', 'in:accept,decline,ignore'],
        ]);

        $user = Auth::user();
        $interest = Interest::with(['sender', 'recipient'])->where('recipient_id', $user->id)->findOrFail($interestId);

        if ($user->hasBlockedRelationshipWith($interest->sender)) {
            return back()->with('error', 'This interaction is unavailable because one of the profiles has been blocked.');
        }

        // Guard: Prevent multiple responses on an already accepted or declined interest
        if ($interest->status !== 'pending') {
            return back()->with('info', "This interest request has already been {$interest->status}.");
        }

        // Auto-mark any unread notifications related to this interest as read
        $user->unreadNotifications->each(function ($n) use ($interest) {
            if (($n->data['interest_id'] ?? null) == $interest->id) {
                $n->markAsRead();
            }
        });

        $action = $request->action;

        if ($action === 'accept' && $this->waliService->isHeldForFullProxy($interest)) {
            return back()->with('info', 'Your guardian answers requests for you. They can accept this one from their dashboard.');
        }

        if ($action === 'accept') {
            $interest->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            AuditLog::record($user->id, 'interest_accepted', 'Interest', $interest->id);

            // Check if wali approval is still pending
            if ($interest->wali_approval_status === 'pending') {
                $this->notificationService->interestResponded($interest, 'accepted');

                return back()->with('info', 'You accepted the interest request! Messaging will unlock as soon as your linked guardian (Wali) confirms approval.');
            }

            // Otherwise, unlock conversation immediately!
            $conversation = $this->waliService->createOrUnlockConversation($interest);
            $this->notificationService->interestResponded($interest, 'accepted', $conversation);

            return redirect()->route('chat.show', $conversation->id)->with('success', 'Mutual interest confirmed! You may now begin halal conversation.');
        }

        if ($action === 'decline') {
            $interest->update([
                'status' => 'declined',
                'responded_at' => now(),
            ]);
            AuditLog::record($user->id, 'interest_declined', 'Interest', $interest->id);
            $this->notificationService->interestResponded($interest, 'declined');

            return back()->with('info', 'Interest request politely declined.');
        }

        if ($action === 'ignore') {
            $interest->update(['status' => 'ignored']);

            return back()->with('info', 'Interest request moved to ignored.');
        }

        return back();
    }
}
