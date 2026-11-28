<?php

namespace Database\Seeders;

use App\Models\Occasion;
use App\Models\User;
use App\Models\UserOccasion;
use Illuminate\Database\Seeder;

class UserOccasionSeeder extends Seeder
{
    public function run(): void
    {
        $u = User::where('role', 'user')->pluck('id', 'username');
        $o = Occasion::pluck('id', 'slug');

        $rows = [
            ['zain.h', 'birthday', 'My birthday', 20, true],
            ['ahmad.n', 'wedding', 'Our wedding', 60, false],
            ['saba.k', 'graduation', 'My graduation', 45, false],
            ['lina.o', 'new-baby', 'Welcoming our baby', 30, false],
            ['rania.m', 'birthday', 'My birthday', 75, true],
        ];

        foreach ($rows as [$user, $occasion, $title, $inDays, $yearly]) {
            UserOccasion::create([
                'user_id' => $u[$user],
                'occasion_id' => $o[$occasion],
                'title' => $title,
                'occasion_date' => now()->addDays($inDays)->toDateString(),
                'is_yearly' => $yearly,
            ]);
        }
    }
}
