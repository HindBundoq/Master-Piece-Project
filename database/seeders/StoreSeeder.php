<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StoreSeeder extends Seeder
{
    /**
     * Fictional stores (no real brand names) in every status,
     * so the admin dashboard has something to approve, reject and pause.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        $stores = [
            // name, owner first, owner last, status, plan, commission, register no
            ['Bright Home Electronics', 'Khaled', 'Yousef', 'active', 'premium', 8.00, 'CR-100231'],
            ['Rose & Oud Beauty', 'Dana', 'Sharif', 'active', 'basic', 10.00, 'CR-100512'],
            ['Urban Thread', 'Tariq', 'Hamdan', 'active', 'basic', 10.00, 'CR-100877'],
            ['Nova Tech', 'Basel', 'Qasem', 'paused', 'basic', 10.00, 'CR-101045'],
            ['Gadget Corner', 'Hala', 'Barakat', 'pending', null, null, 'CR-101390'],
            ['Bloom Boutique', 'Maya', 'Awad', 'pending', null, null, null],
            ['Quick Deals', 'Fadi', 'Nasser', 'rejected', null, null, null],
        ];

        foreach ($stores as $i => [$name, $first, $last, $status, $plan, $commission, $register]) {
            $slug = Str::slug($name);

            // The store owner account is created when the application is submitted.
            $owner = (new User)->forceFill([
                'first_name' => $first,
                'last_name' => $last,
                'username' => $slug,
                'email' => 'owner@'.$slug.'.test',
                'phone' => '+96278000000'.($i + 1),
                'password' => 'password',
                'role' => 'store_owner',
                'email_verified_at' => now(),
            ]);
            $owner->save();

            $store = Store::create([
                'owner_id' => $owner->id,
                'name' => $name,
                'slug' => $slug,
                'logo' => 'stores/'.$slug.'.png',
                'description' => 'Partner store on ToGift: '.$name.'.',
                'phone' => $owner->phone,
                'email' => 'hello@'.$slug.'.test',
                'commercial_register_no' => $register,
                'application_message' => 'We would like to sell our products on ToGift.',
            ]);

            // Admin-only fields: set them explicitly, like the approve/reject actions will do.
            $reviewed = $status !== 'pending';
            $store->forceFill([
                'status' => $status,
                'plan' => $plan,
                'commission_rate' => $commission,
                'subscription_free_until' => $status === 'active' ? now()->addMonths(config('togift.free_months_for_new_stores'))->toDateString() : null,
                'rejection_reason' => $status === 'rejected' ? 'Missing commercial register number.' : null,
                'reviewed_by' => $reviewed ? $admin->id : null,
                'reviewed_at' => $reviewed ? now()->subDays(10 - $i) : null,
            ])->save();
        }
    }
}
