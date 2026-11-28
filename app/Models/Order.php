<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    /**
     * Orders are created by the checkout logic, not by free forms,
     * so we guard only the id. Never pass $request->all() to Order::create().
     */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:3',
            'quantity' => 'integer',
            'courier_contacts_recipient' => 'boolean',
            'is_anonymous' => 'boolean',
            'subtotal' => 'decimal:3',
            'wrapping_fee' => 'decimal:3',
            'delivery_fee' => 'decimal:3',
            'points_discount' => 'decimal:3',
            'credit_used' => 'decimal:3',
            'total' => 'decimal:3',
            'paid_at' => 'datetime',
            'preparing_at' => 'datetime',
            'handed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
    }
}
