<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'provider',
        'method',
        'payos_order_code',
        'payment_link_id',
        'gateway_txn_id',
        'amount',
        'status',
        'checkout_url',
        'paid_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'payos_order_code' => 'integer',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
