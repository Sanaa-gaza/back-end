<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenderBroadcast extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'tender_id',
        'created_by',
        'subject',
        'body',
        'channels',
        'recipients_count',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'recipients_count' => 'integer',
        ];
    }

    public function tender(): BelongsTo
    {
        return $this->belongsTo(Tender::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
