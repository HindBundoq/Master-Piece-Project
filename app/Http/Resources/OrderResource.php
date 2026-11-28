<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'type' => $this->type,
            'status' => $this->status,

            'product_name' => $this->product_name,
            'unit_price' => $this->unit_price,
            'quantity' => $this->quantity,

            'store' => $this->whenLoaded('store', fn () => [
                'id' => $this->store->id,
                'name' => $this->store->name,
            ]),
            // Anonymous gifts: the admin still sees the buyer (safety, refunds)
            'buyer' => $this->whenLoaded('buyer', fn () => $this->buyer ? [
                'id' => $this->buyer->id,
                'name' => $this->buyer->name,
                'email' => $this->buyer->email,
            ] : null),
            'guest_name' => $this->guest_name,
            'is_anonymous' => $this->is_anonymous,

            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'delivery_zone' => $this->delivery_zone,
            'address_area' => $this->address_area,
            'address_details' => $this->address_details,
            'courier_contacts_recipient' => $this->courier_contacts_recipient,

            'wrapping_name' => $this->wrapping_name,
            'gift_message' => $this->gift_message,

            'subtotal' => $this->subtotal,
            'wrapping_fee' => $this->wrapping_fee,
            'delivery_fee' => $this->delivery_fee,
            'points_discount' => $this->points_discount,
            'credit_used' => $this->credit_used,
            'total' => $this->total,
            'payment_status' => $this->payment_status,

            // Tracking timeline
            'timeline' => [
                'paid_at' => $this->paid_at?->toDateTimeString(),
                'preparing_at' => $this->preparing_at?->toDateTimeString(),
                'handed_at' => $this->handed_at?->toDateTimeString(),
                'delivered_at' => $this->delivered_at?->toDateTimeString(),
                'cancelled_at' => $this->cancelled_at?->toDateTimeString(),
            ],
            'cancel_reason' => $this->cancel_reason,

            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
