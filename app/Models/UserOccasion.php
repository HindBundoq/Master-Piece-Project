<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserOccasion extends Model
{
    protected $fillable = [
        'user_id',
        'occasion_id',
        'title',
        'occasion_date',
        'is_yearly',
    ];

    protected function casts(): array
    {
        return [
            'occasion_date' => 'date',
            'is_yearly' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function occasion(): BelongsTo
    {
        return $this->belongsTo(Occasion::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }
}
