<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    protected $fillable = [
        'user_id',
        'vehicle_type',
        'vehicle_model',
        'license_plate',
        'work_status',
        'approval_status',
        'approved_by_user_id',
        'approved_at',
        'rating_avg',
        'completed_trips',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'rating_avg' => 'float',
            'completed_trips' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}
