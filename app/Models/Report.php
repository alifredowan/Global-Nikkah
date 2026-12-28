<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    use HasFactory;

    /** What a warned member is told, by report reason. */
    public const WARNING_MESSAGES = [
        'inappropriate_language' => 'Your messages used disrespectful or inappropriate language.',
        'unsolicited_contact_push' => 'You pushed another member to move the conversation off the platform.',
        'harassment' => 'You put pressure on another member or made them uncomfortable.',
        'money_request' => 'You asked another member for money or gifts.',
        'fake_profile' => 'Some details on your profile look misleading.',
        'external_solicitation' => 'You used the platform for advertising or spam.',
        'contact_sharing_violation' => 'You shared contact details before it was allowed.',
        'other' => 'Your activity broke our community rules.',
    ];

    protected $fillable = [
        'reporter_id',
        'reported_id',
        'conversation_id',
        'reason',
        'details',
        'status',
        'action_taken',
        'resolution_notes',
        'moderator_id',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }
}
