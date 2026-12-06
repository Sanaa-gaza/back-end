<?php

namespace App\Models;

use App\Models\Concerns\HasReferenceNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Project extends Model
{
    use HasFactory, HasReferenceNumber;

    public const REFERENCE_PREFIX = 'PRJ';

    /** Same names the frontend already uses. */
    public const STATUSES = ['pending', 'executing', 'delivery', 'completed'];

    protected $fillable = [
        'reference_number',
        'tender_id',
        'offer_id',
        'institution_id',
        'provider_id',
        'title',
        'contract_value',
        'duration_days',
        'status',
        'started_at',
        'expected_end_date',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'contract_value' => 'decimal:2',
            'duration_days' => 'integer',
            'started_at' => 'datetime',
            'expected_end_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
