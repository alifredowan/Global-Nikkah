<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\User;
use App\Models\WaliLink;
use App\Services\WaliWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WaliController extends Controller
{
    public function __construct(
        protected WaliWorkflowService $waliService
    ) {}

    public function dashboard(): View
    {
        $user = Auth::user();

        // If current user is a Wali
        $wards = WaliLink::with(['seeker.profile.primaryPhoto'])
            ->addressedTo($user)
            ->where('status', 'active')
            ->get();

        $invitations = WaliLink::with('seeker')
            ->addressedTo($user)
            ->awaitingReply()
            ->whereNotNull('invite_token')
            ->latest()
            ->get();

        $wardUserIds = $wards->pluck('seeker_user_id')->toArray();

        $pendingInterests = Interest::with(['sender.profile', 'recipient'])
            ->whereIn('recipient_id', $wardUserIds)
            ->where('wali_approval_status', 'pending')
            ->whereIn('status', ['pending', 'accepted'])
            ->latest()
            ->get();

        $chaperonedConversations = Conversation::whereHas('participants', function ($q) use ($user) {
            $q->where('conversation_participants.user_id', $user->id)
                ->where('conversation_participants.role', 'wali_chaperone');
        })->with(['participants', 'latestMessage'])->latest()->get();

        return view('wali.dashboard', compact('wards', 'invitations', 'pendingInterests', 'chaperonedConversations'));
    }

    public function linkForm(): View
    {
        $user = Auth::user();
        $existingLinks = WaliLink::with('wali')->where('seeker_user_id', $user->id)->where('status', '!=', 'revoked')->latest()->get();

        return view('wali.link', compact('user', 'existingLinks'));
    }

    public function linkStore(Request $request): RedirectResponse
    {
        $seeker = Auth::user();

        $request->merge([
            'wali_email' => strtolower(trim((string) $request->input('wali_email'))),
        ]);

        $request->validate([
            'relationship_type' => ['required', 'string', 'in:father,brother,uncle,grandfather,other_mahram'],
            'permission_level' => ['required', 'in:view_only,approve_required,full_proxy'],
            'wali_name' => ['required', 'string', 'max:100'],
            'wali_email' => [
                'required',
                'email',
                'exists:users,email',
                function (string $attribute, mixed $value, \Closure $fail) use ($seeker): void {
                    $normalizedEmail = strtolower(trim((string) $value));
                    if ($normalizedEmail === strtolower($seeker->email)) {
                        $fail('You cannot link yourself as your own Guardian (Wali).');

                        return;
                    }

                    $wali = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
                    if (! $wali) {
                        $fail('No account found with this email. Your guardian must register an account on Global Nikkah first before being linked.');

                        return;
                    }

                    $alreadyLinked = WaliLink::where('seeker_user_id', $seeker->id)
                        ->where(function ($q) use ($wali, $normalizedEmail) {
                            $q->where('wali_user_id', $wali->id)
                                ->orWhere('wali_email', $normalizedEmail);
                        })
                        ->where(fn ($q) => $q->where('status', 'active')->orWhere(fn ($pending) => $pending->awaitingReply()))
                        ->exists();

                    if ($alreadyLinked) {
                        $fail('This guardian is already linked or has a pending invitation with your account.');
                    }
                },
            ],
            'wali_phone' => ['nullable', 'string', 'max:20'],
        ], [
            'wali_email.required' => 'Guardian\'s registered email address is required.',
            'wali_email.exists' => 'No account found with this email. The guardian must register an account on Global Nikkah first before being linked as a Wali.',
        ]);

        $this->waliService->linkWali(
            $seeker,
            $request->relationship_type,
            $request->permission_level,
            $request->wali_name,
            $request->wali_email,
            $request->wali_phone
        );

        $seeker->profile?->update(['wali_required' => true]);

        AuditLog::record($seeker->id, 'wali_linked', 'WaliLink', null, [
            'relationship' => $request->relationship_type,
            'permission' => $request->permission_level,
        ]);

        return back()->with('success', 'Guardian (Wali) link configured! Communication and interest requests will follow your chosen guardian permission settings.');
    }

    /**
     * Either side can end the connection. A seeker can also withdraw an unanswered invitation.
     */
    public function endLink(int $id): RedirectResponse
    {
        $user = Auth::user();
        $link = WaliLink::with(['seeker', 'wali'])->findOrFail($id);
        $isSeeker = $link->seeker_user_id === $user->id;

        abort_unless($isSeeker || $link->isFor($user), 404);

        $wasActive = $link->isActive();

        if (! $wasActive && ! ($isSeeker && $link->isPending())) {
            return back()->with('error', 'This guardian connection has already ended.');
        }

        $this->waliService->endWaliLink($link, $user);

        AuditLog::record($user->id, $wasActive ? 'wali_link_ended' : 'wali_invitation_withdrawn', 'WaliLink', $link->id, [
            'ended_by' => $isSeeker ? 'seeker' : 'wali',
        ]);

        return back()->with('success', match (true) {
            ! $wasActive => 'Invitation withdrawn.',
            $isSeeker => 'Your guardian has been removed, and we have told them.',
            default => "You are no longer the guardian of {$link->seeker->name}. We have told them.",
        });
    }

    public function approveInterest(int $interestId): RedirectResponse
    {
        $wali = Auth::user();
        $interest = Interest::findOrFail($interestId);

        $success = $this->waliService->approveByWali($interest, $wali);

        if (! $success) {
            return back()->with('error', 'You are not authorized to approve this interest request.');
        }

        AuditLog::record($wali->id, 'wali_approved_interest', 'Interest', $interest->id);

        return back()->with('success', $interest->fresh()->canChatUnlock()
            ? 'Request approved. They can now talk, and you can read the conversation.'
            : 'Request approved. The conversation opens once your family member accepts too.');
    }

    public function rejectInterest(int $interestId): RedirectResponse
    {
        $wali = Auth::user();
        $interest = Interest::findOrFail($interestId);

        $success = $this->waliService->rejectByWali($interest, $wali);

        if (! $success) {
            return back()->with('error', 'You are not authorized to decline this interest request.');
        }

        AuditLog::record($wali->id, 'wali_rejected_interest', 'Interest', $interest->id);

        return back()->with('info', 'Interest request declined by Guardian.');
    }

    /**
     * Show guardian invitation page via email link. Only the invited account sees who sent it.
     */
    public function showInvitation(string $token): Response
    {
        $link = WaliLink::where('invite_token', $token)->firstOrFail();

        if (! $link->isFor(Auth::user())) {
            if (Auth::guest()) {
                redirect()->setIntendedUrl(route('wali.invite.show', $token));
            }

            return response()->view('wali.invitation-locked', [], Auth::guest() ? 200 : 403);
        }

        $link->load('seeker.profile.primaryPhoto');

        return response()->view('wali.invitation', compact('link'));
    }

    /**
     * Accept guardian invitation.
     */
    public function acceptInvitation(string $token): RedirectResponse
    {
        $wali = Auth::user();
        $link = $this->findInvitationFor($wali, $token);

        if ($link->isActive()) {
            return redirect()->route('wali.dashboard')->with('info', 'This Guardian connection is already active.');
        }

        if (! $link->isPending() || $link->isExpired()) {
            return redirect()->route('wali.invite.show', $token)->with('error', 'This invitation can no longer be accepted.');
        }

        $this->waliService->approveWaliLink($link, $wali);

        AuditLog::record($wali->id, 'wali_invitation_accepted', 'WaliLink', $link->id, ['email' => $link->wali_email]);

        return redirect()->route('wali.dashboard')->with('success', "Alhamdulillah! You have successfully confirmed guardianship for {$link->seeker->name}.");
    }

    /**
     * Decline guardian invitation. A connection that is already active cannot be ended from the emailed link.
     */
    public function declineInvitation(string $token): RedirectResponse
    {
        $wali = Auth::user();
        $link = $this->findInvitationFor($wali, $token);

        if (! $link->isPending()) {
            return redirect()->route('wali.invite.show', $token)->with('error', 'This invitation has already been answered.');
        }

        $this->waliService->declineWaliLink($link);

        AuditLog::record($wali->id, 'wali_invitation_declined', 'WaliLink', $link->id, ['email' => $link->wali_email]);

        return redirect()->route('landing')->with('info', 'Guardian connection request has been declined.');
    }

    private function findInvitationFor(User $user, string $token): WaliLink
    {
        $link = WaliLink::with('seeker')->where('invite_token', $token)->firstOrFail();

        abort_unless($link->isFor($user), 403, 'This invitation was sent to a different account.');

        return $link;
    }
}
