<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dish extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'menu_category_id',
        'platform_category_id',
        'name',
        'description',
        'image_url',
        'cloudinary_public_id',
        'price',
        'original_price',
        'is_available',
        'stock_quantity',
        'prep_minutes',
        'rating_avg',
        'rating_count',
        'paused_until',
        'is_hidden',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'is_available' => 'boolean',
            'stock_quantity' => 'integer',
            'prep_minutes' => 'integer',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'paused_until' => 'datetime',
            'is_hidden' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function optionGroups(): BelongsToMany
    {
        return $this->belongsToMany(OptionGroup::class, 'dish_option_groups')
            ->withPivot('sort_order');
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)->where('is_hidden', false);
    }
}
