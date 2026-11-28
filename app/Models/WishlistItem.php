<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WishlistItem extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'user_occasion_id',
        'wrapping_key',
        'note',
        'is_most_wanted',
        'goal_amount',
        'funding_ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_most_wanted' => 'boolean',
            'goal_amount' => 'decimal:3',
            'funding_ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function userOccasion(): BelongsTo
    {
        return $this->belongsTo(UserOccasion::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /** Sum of paid contributions (calculated, not stored = no mismatch). */
    public function fundedAmount(): float
    {
        return (float) $this->contributions()->where('status', 'paid')->sum('amount');
    }
}
