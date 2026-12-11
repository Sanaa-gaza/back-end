<?php

namespace App\Models;

use App\Models\Concerns\HasReferenceNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** "طلب بدء التنفيذ" (S3-11). */
class ProjectStartRequest extends Model
{
    use HasFactory, HasReferenceNumber;

    public const REFERENCE_PREFIX = 'REQ-START';

    public const STATUSES = ['pending', 'approved', 'changes_requested'];

    protected $fillable = [
        'reference_number',
        'project_id',
        'message',
        'proposed_start_date',
        'status',
        'missing_items',
        'decision_note',
        'response_due_at',
        'submitted_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'proposed_start_date' => 'date',
            'missing_items' => 'array',
            'response_due_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'owner');
    }
}
