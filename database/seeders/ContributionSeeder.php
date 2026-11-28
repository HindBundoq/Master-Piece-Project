<?php

namespace Database\Seeders;

use App\Models\Contribution;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContributionSeeder extends Seeder
{
    public function run(): void
    {
        $u = User::where('role', 'user')->pluck('id', 'username');

        $airFryer = $this->item('ahmad.n', 'air-fryer-72l-with-viewing-window');
        $coffee = $this->item('ahmad.n', 'automatic-espresso-coffee-machine');
        $perfume = $this->item('zain.h', 'rose-oud-eau-de-parfum-100ml');

        $rows = [
            // Air fryer: partly funded group gift (one anonymous, one guest)
            [$airFryer, $u['zain.h'], null, 30.000, 'Mabrook!', false],
            [$airFryer, $u['omar.s'], null, 25.000, 'Congratulations to you both.', true],
            [$airFryer, null, 'Yazan (guest)', 20.000, 'From your cousin.', false],

            // Coffee machine: fully funded -> becomes a group_gift order (see OrderSeeder)
            [$coffee, $u['zain.h'], null, 100.000, 'Enjoy your coffee mornings!', false],
            [$coffee, $u['saba.k'], null, 95.000, null, false],
            [$coffee, $u['omar.s'], null, 101.500, 'Mabrook', true],

            // Perfume: small start
            [$perfume, $u['rania.m'], null, 20.000, 'Happy birthday!', false],
        ];

        foreach ($rows as [$item, $contributorId, $guestName, $amount, $message, $anonymous]) {
            Contribution::create([
                'wishlist_item_id' => $item->id,
                'contributor_id' => $contributorId,
                'guest_name' => $guestName,
                'guest_email' => $guestName ? 'guest@example.test' : null,
                'amount' => $amount,
                'message' => $message,
                'is_anonymous' => $anonymous,
                'payment_reference' => 'SANDBOX-'.Str::upper(Str::random(10)),
                'status' => 'paid',
            ]);
        }
    }

    private function item(string $username, string $productSlug): WishlistItem
    {
        return WishlistItem::whereHas('user', fn ($q) => $q->where('username', $username))
            ->whereHas('product', fn ($q) => $q->where('slug', $productSlug))
            ->firstOrFail();
    }
}
