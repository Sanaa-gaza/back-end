<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    use HasFactory;

    /**
     * Every new institution starts with a free trial counted from account creation
     * (Sprint 3 spec, S3-22). Done here so registration and any other creation path
     * get it without having to remember.
     */
    protected static function booted(): void
    {
        static::creating(function (Institution $institution) {
            $institution->trial_ends_at ??= now()->addDays(config('subscriptions.trial_days'));
        });
    }

    protected $fillable = [
        'user_id',
        'institution_name',
        'commercial_registration_number',
        'activity_type',
        'license_file_path',
        'description',
        'status',
        'rejection_reason',
        'verified_at',
        'verified_by',
        'trial_ends_at',
        'subscription_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function tenders(): HasMany
    {
        return $this->hasMany(Tender::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function subscriptionActivations(): HasMany
    {
        return $this->hasMany(SubscriptionActivation::class);
    }
}
