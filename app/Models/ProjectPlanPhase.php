<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectPlanPhase extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'in_progress', 'done'];

    protected $fillable = ['project_id', 'title', 'starts_on', 'ends_on', 'status', 'sort_order'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
