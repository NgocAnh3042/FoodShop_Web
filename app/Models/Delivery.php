<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    protected $fillable = [
        'order_id',
        'driver_id',
        'status',
        'delivery_fee',
        'driver_earning',
        'estimated_distance_km',
        'route_distance_km',
        'estimated_minutes',
        'assigned_at',
        'accepted_at',
        'picked_up_at',
        'delivered_at',
        'otp_hash',
        'otp_expires_at',
        'otp_attempts',
        'otp_verified_at',
        'otp_override_reason',
        'proof_image_url',
        'proof_uploaded_at',
        'otp_last_failed_at',
        'otp_locked_until',
        'verification_status',
        'verification_requested_at',
        'verification_requested_by_user_id',
        'verification_resolved_at',
        'verification_resolved_by_user_id',
        'verification_resolution_note',
    ];

    protected $hidden = ['otp_hash'];

    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'driver_earning' => 'decimal:2',
            'estimated_distance_km' => 'decimal:2',
            'route_distance_km' => 'decimal:2',
            'estimated_minutes' => 'integer',
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_attempts' => 'integer',
            'otp_verified_at' => 'datetime',
            'proof_uploaded_at' => 'datetime',
            'otp_last_failed_at' => 'datetime',
            'otp_locked_until' => 'datetime',
            'verification_requested_at' => 'datetime',
            'verification_resolved_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
