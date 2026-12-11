<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectUpdateRequest extends Model
{
    use HasFactory;

    public const ITEMS = ['progress', 'site_photos', 'completed_work', 'pending_work', 'risks', 'schedule'];

    public const PRIORITIES = ['normal', 'urgent'];

    public const STATUSES = ['open', 'fulfilled'];

    protected $fillable = [
        'project_id',
        'requested_by',
        'items',
        'details',
        'priority',
        'due_at',
        'status',
        'fulfilled_by_update_id',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'due_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function fulfilledBy(): BelongsTo
    {
        return $this->belongsTo(ProjectUpdate::class, 'fulfilled_by_update_id');
    }
}
