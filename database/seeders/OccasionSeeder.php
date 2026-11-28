<?php

namespace Database\Seeders;

use App\Models\Occasion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OccasionSeeder extends Seeder
{
    public function run(): void
    {
        $occasions = [
            ['Birthday', 'عيد ميلاد', 'cake'],
            ['Wedding', 'زفاف', 'favorite'],
            ['Graduation', 'تخرج', 'school'],
            ['New baby', 'مولود جديد', 'child_care'],
            ['Get well soon', 'سلامتك', 'local_florist'],
            ['Thank you', 'شكراً', 'volunteer_activism'],
            ['Just because', 'بدون مناسبة', 'redeem'],
        ];

        foreach ($occasions as $i => [$en, $ar, $icon]) {
            Occasion::create([
                'name_en' => $en,
                'name_ar' => $ar,
                'slug' => Str::slug($en),
                'icon' => $icon,
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }
}
