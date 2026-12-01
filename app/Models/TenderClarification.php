<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Immutable once published: no updated_at, no update/delete endpoints. */
class TenderClarification extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    public const CATEGORIES = ['technical', 'financial', 'timeline', 'documents', 'general'];

    protected $fillable = [
        'tender_id',
        'created_by',
        'category',
        'title',
        'body',
    ];

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
