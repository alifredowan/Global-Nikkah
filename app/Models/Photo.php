<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    use HasFactory;

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    /**
     * What a moderator can choose, and the words the member reads.
     */
    public const REJECTION_REASONS = [
        'not_the_member' => 'The photo needs to be of you, not a celebrity, a child, a cartoon or an object.',
        'unclear' => 'Your face is not clear enough in this photo.',
        'group' => 'There are other people in this photo. Please use one with only you in it.',
        'immodest' => 'This photo does not meet our modesty rules.',
        'contact_details' => 'There is a phone number, username or link in this photo.',
        'other' => 'This photo does not meet our photo rules.',
    ];

    /**
     * A new photo stays hidden until someone has checked it.
     */
    protected $attributes = [
        'moderation_status' => self::PENDING,
    ];

    protected $fillable = [
        'profile_id',
        'file_path',
        'is_primary',
        'is_private',
        'is_blurred',
        'moderation_status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $hidden = [
        'file_path',
        'reviewed_by',
    ];

    protected $appends = [
        'display_url',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_private' => 'boolean',
            'is_blurred' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('moderation_status', self::APPROVED);
    }

    /**
     * Photos for one tab of the review page. Suspended members are left out because nobody can see their photos.
     */
    public function scopeForReview(Builder $query, string $tab): void
    {
        $query->whereHas('profile.user', fn (Builder $user) => $user->where('is_active', true));

        match ($tab) {
            'unchecked' => $query->where('moderation_status', self::APPROVED)->whereNull('reviewed_at'),
            'approved' => $query->where('moderation_status', self::APPROVED)->whereNotNull('reviewed_at'),
            'rejected' => $query->where('moderation_status', self::REJECTED),
            default => $query->where('moderation_status', self::PENDING),
        };
    }

    public function isApproved(): bool
    {
        return $this->moderation_status === self::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->moderation_status === self::REJECTED;
    }

    /**
     * Until a photo is approved, only its owner and the people who check photos may see it in any form.
     */
    public function isOpenTo(?User $viewer): bool
    {
        return $this->isApproved()
            || ($viewer && ($viewer->id === $this->profile?->user_id
                || ($viewer->isModerator() && $viewer->hasPermission('manage_verifications'))));
    }

    public function getUrlAttribute(): string
    {
        return $this->displayUrl();
    }

    public function getDisplayUrlAttribute(): string
    {
        return route('photos.view', $this->id);
    }

    public function displayUrl(?User $viewer = null): string
    {
        return route('photos.view', $this->id);
    }
}
