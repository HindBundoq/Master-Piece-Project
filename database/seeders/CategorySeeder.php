<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Electronics & home appliances', 'الإلكترونيات والأجهزة المنزلية', 'devices'],
            ['Beauty & care', 'التجميل والعناية', 'spa'],
            ['Fashion', 'الأزياء', 'checkroom'],
        ];

        foreach ($categories as $i => [$en, $ar, $icon]) {
            Category::create([
                'name_en' => $en,
                'name_ar' => $ar,
                'slug' => Str::slug($en), // "Beauty & care" -> "beauty-care"
                'icon' => $icon,
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }
}
