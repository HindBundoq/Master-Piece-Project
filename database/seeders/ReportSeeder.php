<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReportSeeder extends Seeder
{
    public function run(): void
    {
        $lina = User::where('username', 'lina.o')->first();
        $order = Order::where('recipient_user_id', $lina->id)->first();

        Report::create([
            'reporter_id' => $lina->id,
            'order_id' => $order?->id,
            'reason' => 'The gift box arrived slightly damaged.',
            'status' => 'open',
        ]);
    }
}
