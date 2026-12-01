<?php

namespace App\Models;

use App\Models\Concerns\HasReferenceNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Offer extends Model
{
    use HasFactory, HasReferenceNumber;

    public const REFERENCE_PREFIX = 'OFF';

    public const STATUSES = ['new', 'reviewed', 'shortlisted', 'accepted', 'rejected', 'withdrawn'];

    protected $fillable = [
        'reference_number',
        'tender_id',
        'provider_id',
        'total_price',
        'execution_duration_days',
        'validity_days',
        'warranty_months',
        'team_size',
        'start_within_days',
        'cover_message',
        'strengths',
        'status',
        'rejection_reason',
        'internal_note',
        'reviewed_at',
        'decided_at',
        'submitted_at',
    ];

    /** Institution-only — never serialised by default. */
    protected $hidden = [
        'internal_note',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'execution_duration_days' => 'integer',
            'validity_days' => 'integer',
            'warranty_months' => 'integer',
            'team_size' => 'integer',
            'start_within_days' => 'integer',
            'strengths' => 'array',
            'reviewed_at' => 'datetime',
            'decided_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function technicalItems(): HasMany
    {
        return $this->hasMany(OfferTechnicalItem::class)->orderBy('sort_order');
    }

    public function priceItems(): HasMany
    {
        return $this->hasMany(OfferPriceItem::class)->orderBy('sort_order');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'owner');
    }
}
