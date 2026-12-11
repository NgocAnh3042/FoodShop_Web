<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Store extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id',
        'name',
        'description',
        'logo_url',
        'cover_url',
        'address_line',
        'district',
        'city',
        'latitude',
        'longitude',
        'phone',
        'email',
        'is_open',
        'closed_until',
        'closure_reason',
        'status',
        'rating_avg',
        'rating_count',
        'avg_prep_minutes',
        'open_time',
        'close_time',
        'order_notify',
        'sound_notify',
        'push_notify',
        'email_notify',
        'promo_notify',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_open' => 'boolean',
            'closed_until' => 'datetime',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'avg_prep_minutes' => 'integer',
            'order_notify' => 'boolean',
            'sound_notify' => 'boolean',
            'push_notify' => 'boolean',
            'email_notify' => 'boolean',
            'promo_notify' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(MenuCategory::class)->orderBy('sort_order');
    }

    public function dishes(): HasMany
    {
        return $this->hasMany(Dish::class);
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(OptionGroup::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
