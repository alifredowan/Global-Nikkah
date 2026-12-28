<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\AccountReinstatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MemberController extends Controller
{
    private const STATUSES = ['all', 'active', 'suspended', 'paused'];

    private const HISTORY_ACTIONS = ['member_suspended', 'member_reinstated', 'member_gender_corrected', 'account_deactivated'];

    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255']]);

        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : 'all';
        $search = trim((string) $request->query('search'));

        $members = User::query()
            ->members()
            ->with('profile')
            ->withCount('reportsReceived')
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->whereLike('name', '%'.$search.'%')
                ->orWhereLike('email', '%'.$search.'%')))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'suspended', fn ($query) => $query->where('is_active', false)->whereNull('deactivation_reason'))
            ->when($status === 'paused', fn ($query) => $query->where('is_active', false)->whereNotNull('deactivation_reason'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.members', compact('members', 'status', 'search'));
    }

    public function show(int $id): View
    {
        $member = User::query()->members()->with(['profile', 'activeSubscription'])->findOrFail($id);

        $reports = $member->reportsReceived()->with(['reporter', 'moderator'])->latest()->limit(20)->get();

        $history = AuditLog::with('user')
            ->where('target_type', 'User')
            ->where('target_id', $member->id)
            ->whereIn('action', self::HISTORY_ACTIONS)
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('admin.member', compact('member', 'reports', 'history'));
    }

    public function suspend(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Write why you are suspending this member. Only staff can see it.',
        ]);

        $member = User::query()->members()->findOrFail($id);

        if ($member->isSuspended()) {
            return back()->with('error', 'This member is already suspended.');
        }

        $member->suspend();

        AuditLog::record(Auth::id(), 'member_suspended', 'User', $member->id, ['reason' => $validated['reason']]);

        return back()->with('success', "{$member->name} is suspended and signed out.");
    }

    public function reinstate(int $id): RedirectResponse
    {
        $member = User::query()->members()->findOrFail($id);

        if ($member->is_active) {
            return back()->with('error', 'This account is already active.');
        }

        $wasSuspended = $member->isSuspended();

        $member->update(['is_active' => true, 'deactivation_reason' => null]);
        $member->notify(new AccountReinstatedNotification);

        AuditLog::record(Auth::id(), 'member_reinstated', 'User', $member->id, ['was' => $wasSuspended ? 'suspended' : 'paused']);

        return back()->with('success', "{$member->name} can sign in again. We have emailed them.");
    }

    public function correctGender(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['gender' => ['required', 'in:male,female']]);

        $member = User::query()->members()->where('role', 'seeker')->findOrFail($id);
        $previousGender = $member->gender;

        if ($previousGender === $validated['gender']) {
            return back()->with('error', 'That is already the gender on this account.');
        }

        // The badge vouches for the details on the reviewed ID, so it does not carry over to a different gender.
        $member->update(['gender' => $validated['gender'], 'is_verified' => false]);

        AuditLog::record(Auth::id(), 'member_gender_corrected', 'User', $member->id, [
            'from' => $previousGender,
            'to' => $validated['gender'],
        ]);

        return back()->with('success', 'Gender corrected. The member needs to send their ID again to get the verified badge.');
    }
}
