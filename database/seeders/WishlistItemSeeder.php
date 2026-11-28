<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use App\Models\UserOccasion;
use App\Models\WishlistItem;
use Illuminate\Database\Seeder;

class WishlistItemSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->get()->keyBy('username');
        $products = Product::all()->keyBy('slug');

        $items = [
            // user, product slug, wrapping, most wanted, status, note
            ['ahmad.n', 'air-fryer-72l-with-viewing-window', 'ribbon_box', true, 'open', 'For our new kitchen.'],
            ['ahmad.n', 'automatic-espresso-coffee-machine', 'luxury_box', true, 'purchased', 'We both love coffee.'],
            ['ahmad.n', '55-inch-qled-smart-tv', 'kraft', false, 'open', null],
            ['zain.h', 'rose-oud-eau-de-parfum-100ml', 'ribbon_box', true, 'open', 'I love sweet floral scents.'],
            ['zain.h', 'wireless-noise-cancelling-headphones', 'kraft', false, 'purchased', null],
            ['saba.k', '14-inch-laptop-16gb-ram-512gb-ssd', 'kraft', true, 'open', 'For my master\'s degree.'],
            ['lina.o', 'baby-care-gift-box', 'ribbon_box', false, 'open', null],
            ['rania.m', 'mini-leather-shoulder-bag', 'luxury_box', true, 'open', null],
        ];

        foreach ($items as [$username, $slug, $wrapping, $mostWanted, $status, $note]) {
            $user = $users[$username];
            $product = $products[$slug];
            $occasion = UserOccasion::where('user_id', $user->id)->first();

            // Group gift goal = price + wrapping + delivery (delivery counted once)
            $goal = $product->price
                + config("togift.wrapping_options.$wrapping.price")
                + config("togift.delivery_fees.$user->address_zone");

            WishlistItem::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'user_occasion_id' => $occasion?->id,
                'wrapping_key' => $wrapping,
                'note' => $note,
                'is_most_wanted' => $mostWanted,
                'goal_amount' => $goal,
                'funding_ends_at' => $occasion ? $occasion->occasion_date->copy()->subDays(3) : null,
                'status' => $status,
            ]);
        }
    }
}
