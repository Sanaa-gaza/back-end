<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectHandoverDocument extends Model
{
    use HasFactory;

    public const TYPES = [
        'site_handover_report',
        'as_built_drawings',
        'warranty_certificates',
        'operation_manuals',
        'final_clearance',
    ];

    public const STATUSES = ['received', 'requested', 'missing'];

    protected $fillable = ['handover_id', 'type', 'status', 'attachment_id', 'requested_at'];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime'];
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(ProjectHandover::class, 'handover_id');
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }
}
