<?php

namespace App\Models;

use App\Services\VerificationDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRequest extends Model
{
    use HasFactory;

    protected $hidden = [
        'document_path',
        'selfie_path',
    ];

    protected $fillable = [
        'user_id',
        'document_type',
        'document_path',
        'selfie_path',
        'status',
        'reviewer_id',
        'rejection_reason',
        'reviewed_at',
        'documents_deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'documents_deleted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Reviewed requests that still have files after the time we keep them. Requests still waiting are never included.
     */
    public function scopeDocumentsDueForDeletion(Builder $query, int $extraDays = 0): void
    {
        $cutoff = now()->subDays(VerificationDocumentService::RETENTION_DAYS + $extraDays);

        $query->whereIn('status', ['approved', 'rejected'])
            ->where(fn (Builder $files) => $files->whereNotNull('document_path')->orWhereNotNull('selfie_path'))
            ->where(fn (Builder $reviewed) => $reviewed
                ->where('reviewed_at', '<=', $cutoff)
                ->orWhere(fn (Builder $undated) => $undated->whereNull('reviewed_at')->where('updated_at', '<=', $cutoff)));
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
