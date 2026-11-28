<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;

class WalletTransactionSeeder extends Seeder
{
    public function run(): void
    {
        // Points earned for every paid (not cancelled) order: 1 point per JOD
        $orders = Order::whereNotNull('buyer_id')->where('status', '!=', 'cancelled')->get();

        foreach ($orders as $order) {
            WalletTransaction::create([
                'user_id' => $order->buyer_id,
                'kind' => 'points',
                'amount' => floor($order->total * config('togift.points_per_jod')),
                'reason' => 'earned',
                'order_id' => $order->id,
            ]);
        }

        // Zain redeemed some points
        $zain = User::where('username', 'zain.h')->first();
        WalletTransaction::create([
            'user_id' => $zain->id,
            'kind' => 'points',
            'amount' => -20,
            'reason' => 'redeemed',
        ]);

        // Store credit from an unfunded group gift (example)
        $lina = User::where('username', 'lina.o')->first();
        WalletTransaction::create([
            'user_id' => $lina->id,
            'kind' => 'credit',
            'amount' => 15.000,
            'reason' => 'unfunded_contribution',
        ]);
    }
}
