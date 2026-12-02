<?php

namespace App\Models;

use App\Models\Concerns\HasReferenceNumber;
use App\Support\TenderRules;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Tender extends Model
{
    use HasFactory, HasReferenceNumber;

    public const REFERENCE_PREFIX = 'TEN';

    public const STATUSES = ['draft', 'open', 'paused', 'awarded', 'completed', 'cancelled'];

    protected $fillable = [
        'institution_id',
        'reference_number',
        'title',
        'category_id',
        'governorate_id',
        'area_id',
        'latitude',
        'longitude',
        'description',
        'scope_of_work',
        'qualification_requirements',
        'estimated_budget',
        'execution_duration_days',
        'expected_start_date',
        'offers_deadline',
        'contact_name',
        'contact_title',
        'contact_email',
        'status',
        'cancellation_reason',
        'views_count',
        'saves_count',
        'published_at',
        'cancelled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'estimated_budget' => 'decimal:2',
            'execution_duration_days' => 'integer',
            'expected_start_date' => 'date',
            'offers_deadline' => 'datetime',
            'views_count' => 'integer',
            'saves_count' => 'integer',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TenderCategory::class, 'category_id');
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'tender_services');
    }

    public function clarifications(): HasMany
    {
        return $this->hasMany(TenderClarification::class);
    }

    public function broadcasts(): HasMany
    {
        return $this->hasMany(TenderBroadcast::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'owner');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /** Share of the publish-mandatory fields already filled, 0–100 (the wizard's progress card). */
    public function completionPercent(): int
    {
        $required = TenderRules::REQUIRED_FOR_PUBLISH;
        $filled = collect($required)->filter(fn ($field) => filled($this->getAttribute($field)))->count();

        return (int) round($filled / count($required) * 100);
    }

    /** Open and still before the deadline — the only state in which providers may submit offers. */
    public function isAcceptingOffers(): bool
    {
        return $this->status === 'open'
            && $this->offers_deadline !== null
            && $this->offers_deadline->isFuture();
    }
}
