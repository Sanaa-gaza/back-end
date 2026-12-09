<?php

namespace App\Models;

use App\Models\Concerns\HasReferenceNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A formal letter (Sprint 3 spec, S3-16). Different from chat (S3-21). */
class Correspondence extends Model
{
    use HasFactory, HasReferenceNumber;

    public const REFERENCE_PREFIX = 'COR';

    public const TYPES = ['extension_request', 'payment_request', 'milestone_notice', 'clarification_request', 'reply', 'general'];

    public const STATUSES = ['new', 'under_review', 'replied', 'closed'];

    protected $fillable = [
        'reference_number',
        'project_id',
        'offer_id',
        'parent_id',
        'sender_id',
        'recipient_id',
        'type',
        'subject',
        'body',
        'status',
        'read_at',
        'sender_archived_at',
        'recipient_archived_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'sender_archived_at' => 'datetime',
            'recipient_archived_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
