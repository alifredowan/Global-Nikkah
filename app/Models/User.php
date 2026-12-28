<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\WelcomeVerificationNotification;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, MustVerifyEmailTrait, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'phone_verified_at',
        'email_verified_at',
        'password',
        'role',
        'permissions',
        'notification_preferences',
        'gender',
        'dob',
        'marital_status',
        'is_verified',
        'is_active',
        'is_incognito',
        'deactivation_reason',
    ];

    /**
     * Contact and account details stay out of every JSON response unless the owner asks for them (see withOwnDetails).
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_timestep',
        ...self::OWNER_ONLY,
    ];

    private const OWNER_ONLY = [
        'email',
        'phone',
        'dob',
        'email_verified_at',
        'phone_verified_at',
        'permissions',
        'notification_preferences',
        'deactivation_reason',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'dob' => 'date',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'is_incognito' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'permissions' => 'array',
            'notification_preferences' => 'array',
            'password' => 'hashed',
        ];
    }

    /**
     * Always lowercase and trim email to prevent duplicate accounts.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null ? strtolower(trim($value)) : null,
            set: fn (?string $value) => $value !== null ? strtolower(trim($value)) : null,
        );
    }

    /**
     * Include the private account details, for responses sent to the account's owner.
     */
    public function withOwnDetails(): self
    {
        return $this->makeVisible(self::OWNER_ONLY);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function photos(): HasManyThrough
    {
        return $this->hasManyThrough(Photo::class, Profile::class);
    }

    public function sentInterests(): HasMany
    {
        return $this->hasMany(Interest::class, 'sender_id');
    }

    public function receivedInterests(): HasMany
    {
        return $this->hasMany(Interest::class, 'recipient_id');
    }

    public function waliLinksAsSeeker(): HasMany
    {
        return $this->hasMany(WaliLink::class, 'seeker_user_id');
    }

    public function waliLinks(): HasMany
    {
        return $this->waliLinksAsSeeker();
    }

    public function waliLinksAsWali(): HasMany
    {
        return $this->hasMany(WaliLink::class, 'wali_user_id');
    }

    /**
     * The gender this account may search. A guardian searches for the people they look after, so without
     * anyone linked to them there is nobody to search for.
     */
    public function searchableGender(?string $requested = null): ?string
    {
        $opposites = ['male' => 'female', 'female' => 'male'];

        if (! $this->isWali()) {
            return $opposites[$this->gender] ?? $requested ?? 'female';
        }

        $genders = $this->activeWards()->pluck('gender')->filter()->unique()->map(fn (string $gender): string => $opposites[$gender]);

        return $genders->contains($requested) ? $requested : $genders->first();
    }

    public function canViewProfileOf(self $target): bool
    {
        if ($this->isWali()) {
            return $this->activeWards()->contains(fn (self $ward): bool => $ward->is($target)
                || ($ward->gender !== $target->gender && ! $ward->hasBlockedRelationshipWith($target)));
        }

        return ! $this->isSeeker() || ! $this->gender || ! $target->gender || $this->gender !== $target->gender;
    }

    /**
     * @return Collection<int, self>
     */
    private function activeWards(): Collection
    {
        return self::whereIn('id', $this->waliLinksAsWali()->where('status', 'active')->select('seeker_user_id'))->get();
    }

    /**
     * Get active linked Wali user if seeker is Wali-dependent.
     */
    public function getActiveWaliUser(): ?self
    {
        $link = $this->waliLinksAsSeeker()
            ->where('status', 'active')
            ->whereNotNull('wali_user_id')
            ->with('wali')
            ->first();

        return $link?->wali;
    }

    /**
     * Check if user is Wali dependent (active link or wali_required flag on profile).
     */
    public function isWaliDependent(): bool
    {
        return $this->waliLinksAsSeeker()->where('status', 'active')->exists()
            || (bool) ($this->profile?->wali_required ?? false);
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot('role', 'last_read_at', 'is_typing')
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->latestOfMany();
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function reportsMade(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function reportsReceived(): HasMany
    {
        return $this->hasMany(Report::class, 'reported_id');
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'blocked_users', 'blocker_user_id', 'blocked_user_id')
            ->withTimestamps();
    }

    public function blockedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'blocked_users', 'blocked_user_id', 'blocker_user_id')
            ->withTimestamps();
    }

    public function hasBlockedRelationshipWith(self $otherUser): bool
    {
        return $this->blockedUsers()->whereKey($otherUser->id)->exists()
            || $this->blockedByUsers()->whereKey($otherUser->id)->exists();
    }

    public function unreadMessagesCount(): int
    {
        return Message::query()
            ->join('conversation_participants', 'conversation_participants.conversation_id', '=', 'messages.conversation_id')
            ->where('conversation_participants.user_id', $this->id)
            ->where('messages.sender_id', '!=', $this->id)
            ->where(function ($query) {
                $query->whereNull('conversation_participants.last_read_at')
                    ->orWhereColumn('messages.created_at', '>', 'conversation_participants.last_read_at');
            })
            ->count('messages.id');
    }

    /**
     * @return array<string, bool>
     */
    public function notificationPreferences(): array
    {
        return array_merge([
            'email_notifications' => true,
            'interest_notifications' => true,
            'message_notifications' => true,
            'wali_notifications' => true,
            'saved_search_notifications' => true,
            'marriage_notifications' => true,
        ], $this->notification_preferences ?? []);
    }

    public function allowsNotification(string $category): bool
    {
        return (bool) ($this->notificationPreferences()[$category] ?? true);
    }

    public function profileViewsGiven(): HasMany
    {
        return $this->hasMany(ProfileView::class, 'viewer_id');
    }

    public function profileViewsReceived(): HasMany
    {
        return $this->hasMany(ProfileView::class, 'viewed_id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class, 'user_id');
    }

    public function bookmarkedBy(): HasMany
    {
        return $this->hasMany(Bookmark::class, 'bookmarked_user_id');
    }

    public function hasBookmarked(int $targetUserId): bool
    {
        return $this->bookmarks()->where('bookmarked_user_id', $targetUserId)->exists();
    }

    public function marriagesAsGroom(): HasMany
    {
        return $this->hasMany(Marriage::class, 'groom_id');
    }

    public function marriagesAsBride(): HasMany
    {
        return $this->hasMany(Marriage::class, 'bride_id');
    }

    public function activeMarriage(): ?Marriage
    {
        return Marriage::with(['groom.profile', 'bride.profile'])
            ->where(function ($q) {
                $q->where('groom_id', $this->id)->orWhere('bride_id', $this->id);
            })
            ->where('status', 'confirmed')
            ->latest('confirmed_at')
            ->first();
    }

    public function pendingMarriage(): ?Marriage
    {
        return Marriage::with(['groom.profile', 'bride.profile', 'initiator'])
            ->where(function ($q) {
                $q->where('groom_id', $this->id)->orWhere('bride_id', $this->id);
            })
            ->where('status', 'pending_confirmation')
            ->latest()
            ->first();
    }

    public function spouse(): ?self
    {
        $marriage = $this->activeMarriage();

        return $marriage ? $marriage->spouseOf($this) : null;
    }

    public function isMarried(): bool
    {
        return $this->marital_status === 'married' || $this->activeMarriage() !== null;
    }

    /**
     * Everyone except staff.
     */
    public function scopeMembers(Builder $query): Builder
    {
        return $query->whereNotIn('role', ['moderator', 'admin', 'super_admin']);
    }

    /**
     * Closed by staff. A member who closed their own account always has a deactivation reason.
     */
    public function isSuspended(): bool
    {
        return ! $this->is_active && $this->deactivation_reason === null;
    }

    public function suspend(): void
    {
        $this->update(['is_active' => false, 'deactivation_reason' => null]);
        $this->tokens()->delete();
    }

    // Role helpers
    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    public function isModerator(): bool
    {
        return in_array($this->role, ['moderator', 'admin', 'super_admin'], true);
    }

    /**
     * Determine if the user has verified their email address.
     * Administrative staff (super_admin, moderator) are exempt; candidates/walis must verify.
     */
    public function hasVerifiedEmail(): bool
    {
        if ($this->isSuperAdmin() || $this->isModerator()) {
            return true;
        }

        return ! is_null($this->email_verified_at);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $permissions = $this->permissions ?? [];

        return in_array($permission, $permissions, true);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_enabled && filled($this->two_factor_secret);
    }

    public function mustUseTwoFactor(): bool
    {
        return $this->isModerator() && config('auth.staff_two_factor_required');
    }

    public function isWali(): bool
    {
        return $this->role === 'wali';
    }

    public function isSeeker(): bool
    {
        return $this->role === 'seeker';
    }

    public function getAgeAttribute(): ?int
    {
        return $this->dob ? Carbon::parse($this->dob)->age : null;
    }

    /**
     * First word of the member's name, for public listings that should not reveal full names.
     */
    public function getFirstNameAttribute(): string
    {
        return Str::before(trim((string) $this->name), ' ');
    }

    public function getPlanAttribute(): string
    {
        $sub = $this->activeSubscription;

        return $sub ? $sub->plan : 'free';
    }

    public function isPremium(): bool
    {
        if ($this->plan === 'free') {
            return false;
        }

        $sub = $this->activeSubscription;
        if (! $sub || ! $sub->isActive()) {
            return false;
        }

        return true;
    }

    public function isPro(): bool
    {
        return $this->isPremium();
    }

    public function canUseAdvancedFilters(): bool
    {
        if ($this->isAdmin() || $this->isWali()) {
            return true;
        }

        return $this->isPremium() && ! empty(Subscription::getPlanDetails($this->plan)['advanced_filters']);
    }

    /**
     * Take out the search filters this member's plan does not include.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function allowedSearchFilters(array $filters): array
    {
        $hasAdvancedFilter = array_intersect_key($filters, array_flip(SavedSearch::ADVANCED_FILTERS)) !== [];

        return $hasAdvancedFilter && ! $this->canUseAdvancedFilters()
            ? array_diff_key($filters, array_flip(SavedSearch::ADVANCED_FILTERS))
            : $filters;
    }

    public function isPremiumPlus(): bool
    {
        if ($this->plan === 'premium_plus') {
            return true;
        }

        $planDetails = Subscription::getPlanDetails($this->plan);

        return ! empty($planDetails['profile_boost']);
    }

    /**
     * Send password reset notification.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Send email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new WelcomeVerificationNotification);
    }
}
