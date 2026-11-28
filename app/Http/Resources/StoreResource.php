<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo_url' => $this->logo ? Storage::url($this->logo) : null,
            'description' => $this->description,
            'phone' => $this->phone,
            'email' => $this->email,
            'commercial_register_no' => $this->commercial_register_no,
            'application_message' => $this->application_message,

            'status' => $this->status,
            'plan' => $this->plan,
            'commission_rate' => $this->commission_rate,
            'subscription_free_until' => $this->subscription_free_until?->toDateString(),
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toDateTimeString(),

            // Only when the controller loaded them (avoids extra queries)
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'email' => $this->owner->email,
                'phone' => $this->owner->phone,
            ]),
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ] : null),
            'products_count' => $this->whenCounted('products'),
            'orders_count' => $this->whenCounted('orders'),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
