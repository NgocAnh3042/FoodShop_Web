<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'code',
        'customer_id',
        'store_id',
        'status',
        'receiver_name',
        'receiver_phone',
        'delivery_address',
        'delivery_ward',
        'delivery_district',
        'delivery_city',
        'delivery_lat',
        'delivery_lng',
        'customer_note',
        'subtotal',
        'delivery_fee',
        'service_fee',
        'discount_amount',
        'total_amount',
        'payment_method',
        'payment_status',
        'scheduled_for',
        'prep_reminded_at',
        'dispatch_opened_at',
        'placed_at',
        'accepted_at',
        'ready_at',
        'picked_up_at',
        'delivered_at',
        'cancelled_at',
        'cancel_reason',
        'prep_minutes',
        'estimated_ready_at',
        'handover_code',
        'handover_bag_count',
        'handover_confirmed_at',
        'handover_confirmed_by_user_id',
        'handover_checklist_json',
    ];

    protected function casts(): array
    {
        return [
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'service_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'scheduled_for' => 'datetime',
            'prep_reminded_at' => 'datetime',
            'dispatch_opened_at' => 'datetime',
            'placed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'prep_minutes' => 'integer',
            'estimated_ready_at' => 'datetime',
            'handover_bag_count' => 'integer',
            'handover_confirmed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /** Lần gán tài xế mới nhất = tài xế đang phụ trách đơn */
    public function currentDelivery(): HasOne
    {
        return $this->hasOne(Delivery::class)->latestOfMany();
    }

    public function scopeInProgress($query)
    {
        return $query->whereIn('status', ['pending_payment', 'pending', 'processing', 'accepted', 'shipping']);
    }
}
