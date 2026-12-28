<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSearch extends Model
{
    use HasFactory;

    /** Search filters that need a plan with advanced filters. */
    public const ADVANCED_FILTERS = ['sect', 'prayer_frequency', 'education_level'];

    protected $fillable = [
        'user_id',
        'title',
        'filters',
        'alerts_enabled',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'alerts_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
