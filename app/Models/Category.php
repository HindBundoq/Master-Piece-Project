<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name_en',
        'name_ar',
        'slug',
        'icon',
        'is_active',
        'sort_order',
    ];

    /** Same defaults as the migration, so a new model is correct before it is reloaded. */
    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Usage: Category::active()->get() */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
