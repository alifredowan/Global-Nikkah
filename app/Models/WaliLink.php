<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaliLink extends Model
{
    use HasFactory;

    public const INVITATION_DAYS = 14;

    protected $hidden = [
        'invite_token',
    ];

    protected $fillable = [
        'seeker_user_id',
        'wali_user_id',
        'wali_name',
        'wali_phone',
        'wali_email',
        'relationship_type',
        'permission_level',
        'status',
        'invite_token',
    ];

    public function seeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seeker_user_id');
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_user_id');
    }

    public function isApproveRequired(): bool
    {
        return $this->permission_level === 'approve_required';
    }

    public function isFullProxy(): bool
    {
        return $this->permission_level === 'full_proxy';
    }

    public function isViewOnly(): bool
    {
        return $this->permission_level === 'view_only';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return $this->isPending() && $this->created_at->lte(now()->subDays(self::INVITATION_DAYS));
    }

    /**
     * An invitation belongs to the invited account, not to whoever holds the link.
     */
    public function isFor(?User $user): bool
    {
        if ($user === null || $user->id === $this->seeker_user_id) {
            return false;
        }

        return $this->wali_user_id !== null
            ? $this->wali_user_id === $user->id
            : $this->wali_email !== null && strtolower($this->wali_email) === strtolower($user->email);
    }

    /**
     * Links addressed to this account, including older ones that only hold its email address.
     */
    public function scopeAddressedTo(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $nested) => $nested
            ->where('wali_user_id', $user->id)
            ->orWhere(fn (Builder $byEmail) => $byEmail->whereNull('wali_user_id')->where('wali_email', strtolower($user->email))));
    }

    public function scopeAwaitingReply(Builder $query): Builder
    {
        return $query->where('status', 'pending')->where('created_at', '>', now()->subDays(self::INVITATION_DAYS));
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', 'pending')->where('created_at', '<=', now()->subDays(self::INVITATION_DAYS));
    }
}
