<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** featured_until is admin-only (paid placement), so it is not fillable. */
    protected $fillable = [
        'store_id',
        'category_id',
        'name',
        'slug',
        'description',
        'image',
        'price',
        'stock_quantity',
        'is_active',
    ];

    /** Same defaults as the migration, so a new model is correct before it is reloaded. */
    protected $attributes = [
        'stock_quantity' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:3',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
            'featured_until' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Many-to-many through the occasion_product pivot table. */
    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(Occasion::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Read-only: $product->is_featured */
    protected function isFeatured(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->featured_until !== null && $this->featured_until->isFuture(),
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('featured_until', '>', now());
    }
}
