<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A ticked (or once-ticked) item of a project checklist; labels live in config/projects.php. */
class ProjectChecklistItem extends Model
{
    use HasFactory;

    public const PHASES = ['start', 'handover'];

    protected $fillable = ['project_id', 'phase', 'item_key', 'checked_at', 'checked_by'];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
