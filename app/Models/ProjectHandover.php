<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectHandover extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'changes_requested', 'approved'];

    protected $fillable = [
        'project_id',
        'status',
        'final_payment_amount',
        'inspection_at',
        'inspection_notes',
        'decision_note',
        'submitted_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'final_payment_amount' => 'decimal:2',
            'inspection_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectHandoverDocument::class, 'handover_id');
    }
}
