<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    private int $counter = 0;

    public function run(): void
    {
        $users = User::where('role', 'user')->get()->keyBy('username');
        $products = Product::all()->keyBy('slug');

        // 1) Direct gift: Omar sends lotion to Lina (delivered)
        $this->makeOrder([
            'type' => 'direct',
            'product' => $products['vanilla-body-lotion'],
            'buyer' => $users['omar.s'],
            'recipient' => $users['lina.o'],
            'wrapping' => 'ribbon_box',
            'message' => 'Get well soon, Lina!',
            'status' => 'delivered',
            'daysAgo' => 9,
        ]);

        // 2) Wishlist full: Rania gifts Zain the headphones (preparing)
        $headphones = $this->item('zain.h', 'wireless-noise-cancelling-headphones');
        $this->makeOrder([
            'type' => 'wishlist_full',
            'product' => $headphones->product,
            'buyer' => $users['rania.m'],
            'recipient' => $users['zain.h'],
            'wishlist_item' => $headphones,
            'wrapping' => $headphones->wrapping_key,
            'message' => 'Happy birthday Zain!',
            'status' => 'preparing',
            'daysAgo' => 2,
        ]);

        // 3) Group gift: friends funded Ahmad's coffee machine (handed to delivery)
        $coffee = $this->item('ahmad.n', 'automatic-espresso-coffee-machine');
        $this->makeOrder([
            'type' => 'group_gift',
            'product' => $coffee->product,
            'buyer' => null,
            'recipient' => $users['ahmad.n'],
            'wishlist_item' => $coffee,
            'wrapping' => $coffee->wrapping_key,
            'message' => 'From all your friends. Mabrook!',
            'status' => 'handed_to_delivery',
            'daysAgo' => 4,
        ]);

        // 4) Direct gift to someone not on ToGift, address unknown (paid, new)
        $this->makeOrder([
            'type' => 'direct',
            'product' => $products['rose-oud-eau-de-parfum-100ml'],
            'buyer' => $users['saba.k'],
            'recipient' => null,
            'recipient_name' => 'Noor Ali',
            'recipient_phone' => '+962795551234',
            'wrapping' => 'luxury_box',
            'message' => 'Thank you for everything.',
            'anonymous' => true,
            'status' => 'paid',
            'daysAgo' => 0,
        ]);

        // 5) Cancelled order
        $this->makeOrder([
            'type' => 'direct',
            'product' => $products['classic-white-sneakers'],
            'buyer' => $users['zain.h'],
            'recipient' => $users['saba.k'],
            'wrapping' => 'kraft',
            'message' => null,
            'status' => 'cancelled',
            'daysAgo' => 6,
        ]);
    }

    /**
     * Builds an order with correct money snapshots and status timestamps.
     */
    private function makeOrder(array $d): Order
    {
        $product = $d['product'];
        $recipient = $d['recipient'] ?? null;
        $zone = $recipient?->address_zone ?? 'inside_amman';
        $wrapping = config('togift.wrapping_options.'.$d['wrapping']);
        $deliveryFee = config("togift.delivery_fees.$zone");
        $subtotal = (float) $product->price;
        $total = $subtotal + $wrapping['price'] + $deliveryFee;
        $created = now()->subDays($d['daysAgo'])->setTime(11, 30);
        $isGroup = $d['type'] === 'group_gift';

        // Timeline: fill every step up to the current status
        $steps = ['paid' => 'paid_at', 'preparing' => 'preparing_at', 'handed_to_delivery' => 'handed_at', 'delivered' => 'delivered_at'];
        $timeline = [];
        $reached = false;
        foreach ($steps as $status => $column) {
            if (! $reached) {
                $timeline[$column] = $created->copy()->addHours(count($timeline) * 20);
            }
            if ($status === $d['status']) {
                $reached = true;
            }
        }
        if ($d['status'] === 'cancelled') {
            $timeline = ['paid_at' => $created, 'cancelled_at' => $created->copy()->addHours(3)];
        }

        $this->counter++;

        return Order::create(array_merge([
            'order_number' => 'TG-'.$created->format('Y').'-'.str_pad((string) $this->counter, 6, '0', STR_PAD_LEFT),
            'type' => $d['type'],
            'store_id' => $product->store_id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => 1,
            'buyer_id' => $d['buyer']?->id,
            'wishlist_item_id' => ($d['wishlist_item'] ?? null)?->id,
            'recipient_user_id' => $recipient?->id,
            'recipient_name' => $recipient?->name ?? $d['recipient_name'],
            'recipient_phone' => $recipient?->phone ?? $d['recipient_phone'],
            'delivery_zone' => $zone,
            'address_area' => $recipient?->address_area,
            'address_details' => $recipient?->address_details,
            'courier_contacts_recipient' => $recipient === null,
            'wrapping_name' => $wrapping['name'],
            'gift_message' => $d['message'],
            'is_anonymous' => $d['anonymous'] ?? false,
            'subtotal' => $subtotal,
            'wrapping_fee' => $wrapping['price'],
            'delivery_fee' => $deliveryFee,
            'total' => $total,
            'payment_status' => $isGroup ? null : ($d['status'] === 'cancelled' ? 'refunded' : 'succeeded'),
            'payment_reference' => $isGroup ? null : 'SANDBOX-'.Str::upper(Str::random(10)),
            'status' => $d['status'],
            'cancel_reason' => $d['status'] === 'cancelled' ? 'Out of stock at the store.' : null,
            'created_at' => $created,
            'updated_at' => $created,
        ], $timeline));
    }

    private function item(string $username, string $productSlug): WishlistItem
    {
        return WishlistItem::with('product')
            ->whereHas('user', fn ($q) => $q->where('username', $username))
            ->whereHas('product', fn ($q) => $q->where('slug', $productSlug))
            ->firstOrFail();
    }
}
