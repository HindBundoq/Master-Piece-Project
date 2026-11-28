<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Never sends the password or tokens ($hidden in the model + we list fields here). */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'wishlist_visibility' => $this->wishlist_visibility,
            'address_zone' => $this->address_zone,
            'store' => $this->whenLoaded('store', fn () => $this->store ? [
                'id' => $this->store->id,
                'name' => $this->store->name,
                'status' => $this->store->status,
            ] : null),
            'wishlist_items_count' => $this->whenCounted('wishlistItems'),
            'orders_count' => $this->whenCounted('orders'),
            'followers_count' => $this->whenCounted('followers'),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
