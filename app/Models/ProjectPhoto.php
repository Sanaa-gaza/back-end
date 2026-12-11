<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectPhoto extends Model
{
    use HasFactory;

    public const PHASES = ['before', 'during', 'after'];

    protected $fillable = ['project_id', 'uploaded_by', 'file_path', 'caption', 'phase', 'taken_on', 'approved_at'];

    protected function casts(): array
    {
        return [
            'taken_on' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
