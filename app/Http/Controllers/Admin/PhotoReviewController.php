<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Photo;
use App\Notifications\PhotoReviewedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PhotoReviewController extends Controller
{
    private const TABS = ['waiting', 'unchecked', 'approved', 'rejected'];

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'waiting';

        $photos = Photo::query()
            ->forReview($tab)
            ->with(['profile.user', 'reviewer'])
            ->when(
                in_array($tab, ['waiting', 'unchecked'], true),
                fn ($query) => $query->oldest()->orderBy('id'),
                fn ($query) => $query->latest('reviewed_at')->orderByDesc('id'),
            )
            ->paginate(24)
            ->withQueryString();

        $counts = [
            'waiting' => Photo::query()->forReview('waiting')->count(),
            'unchecked' => Photo::query()->forReview('unchecked')->count(),
        ];

        return view('admin.photos', compact('photos', 'tab', 'counts'));
    }

    public function approve(Photo $photo): RedirectResponse
    {
        $wasVisible = $photo->isApproved();

        $this->review($photo, Photo::APPROVED);

        // A photo that was already showing needs no message about it.
        if (! $wasVisible) {
            $photo->profile->user->notify(new PhotoReviewedNotification);
        }

        return back()->with('success', 'Photo approved.');
    }

    public function reject(Request $request, Photo $photo): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Photo::REJECTION_REASONS))],
        ], [
            'reason.required' => 'Choose a reason so the member knows what to fix.',
        ]);

        $isRepeat = $photo->isRejected();

        $this->review($photo, Photo::REJECTED, $validated['reason']);

        if (! $isRepeat) {
            $photo->profile->user->notify(new PhotoReviewedNotification($validated['reason']));
        }

        return back()->with('success', 'Photo rejected. The member has been told why.');
    }

    private function review(Photo $photo, string $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($photo, $status, $reason): void {
            $photo->update([
                'moderation_status' => $status,
                'rejection_reason' => $reason,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $photo->profile->ensurePrimaryPhoto();
            $photo->profile->updateCompleteness();

            AuditLog::record(Auth::id(), "photo_{$status}", 'Photo', $photo->id, array_filter([
                'member_id' => $photo->profile->user_id,
                'reason' => $reason,
            ]));
        });
    }
}
