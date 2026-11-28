<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image' => $this->image,
            // null when the file does not exist yet -> the dashboard shows a placeholder
            'image_url' => $this->image && Storage::disk('public')->exists($this->image)
                ? Storage::url($this->image)
                : null,
            // Money is sent as a string to keep the 3 decimals: "120.000"
            'price' => $this->price,
            'stock_quantity' => $this->stock_quantity,
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'featured_until' => $this->featured_until?->toDateTimeString(),

            'store' => $this->whenLoaded('store', fn () => [
                'id' => $this->store->id,
                'name' => $this->store->name,
                'status' => $this->store->status,
            ]),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name_en' => $this->category->name_en,
            ]),
            'occasions' => $this->whenLoaded('occasions', fn () => $this->occasions->map(fn ($o) => [
                'id' => $o->id,
                'name_en' => $o->name_en,
            ])),
            'occasion_ids' => $this->whenLoaded('occasions', fn () => $this->occasions->pluck('id')),
            'wishlist_items_count' => $this->whenCounted('wishlistItems'),
            'orders_count' => $this->whenCounted('orders'),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
