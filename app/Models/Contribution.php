<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contribution extends Model
{
    protected $fillable = [
        'wishlist_item_id',
        'contributor_id',
        'guest_name',
        'guest_email',
        'amount',
        'message',
        'is_anonymous',
        'payment_reference',
        'status',
        'thank_you_message',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'is_anonymous' => 'boolean',
        ];
    }

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
    }

    public function contributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contributor_id');
    }
}
