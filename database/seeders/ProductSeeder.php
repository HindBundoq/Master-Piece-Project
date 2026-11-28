<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Images are paths inside storage/app/public/products.
     * Put real photos there later (Unsplash / Pexels), the dashboard shows a placeholder until then.
     */
    public function run(): void
    {
        $stores = Store::pluck('id', 'slug');
        $categories = Category::pluck('id', 'slug');
        $occasions = Occasion::pluck('id', 'slug');

        $products = [
            // store, category, name, price, stock, occasions, featured
            ['bright-home-electronics', 'electronics-home-appliances', 'Air Fryer 7.2L with Viewing Window', 120.000, 15, ['wedding', 'birthday', 'thank-you'], true],
            ['bright-home-electronics', 'electronics-home-appliances', 'Automatic Espresso Coffee Machine', 289.500, 6, ['wedding', 'birthday'], false],
            ['bright-home-electronics', 'electronics-home-appliances', '55 inch QLED Smart TV', 349.000, 4, ['wedding', 'thank-you'], false],
            ['bright-home-electronics', 'electronics-home-appliances', 'Wireless Noise-Cancelling Headphones', 79.750, 20, ['birthday', 'graduation', 'just-because'], true],
            ['bright-home-electronics', 'electronics-home-appliances', '14 inch Laptop, 16GB RAM, 512GB SSD', 549.000, 5, ['graduation'], false],
            ['rose-oud-beauty', 'beauty-care', 'Rose Oud Eau de Parfum 100ml', 85.000, 25, ['birthday', 'thank-you', 'just-because'], false],
            ['rose-oud-beauty', 'beauty-care', 'Vanilla Body Lotion', 15.500, 40, ['thank-you', 'get-well-soon', 'just-because'], false],
            ['rose-oud-beauty', 'beauty-care', 'Hair & Body Mist Gift Set (4 pieces)', 45.000, 18, ['birthday', 'thank-you'], true],
            ['rose-oud-beauty', 'beauty-care', 'Baby Care Gift Box', 32.250, 12, ['new-baby'], false],
            ['urban-thread', 'fashion', 'Retro Down Puffer Jacket', 85.000, 10, ['birthday', 'graduation'], false],
            ['urban-thread', 'fashion', 'Mini Leather Shoulder Bag', 64.900, 8, ['birthday', 'wedding'], false],
            ['urban-thread', 'fashion', 'Everyday Canvas Backpack', 25.000, 30, ['graduation', 'just-because'], false],
            ['urban-thread', 'fashion', 'Classic White Sneakers', 59.000, 14, ['birthday', 'graduation'], false],
            ['nova-tech', 'electronics-home-appliances', 'Smart Fitness Watch', 69.000, 9, ['birthday', 'get-well-soon'], false],
        ];

        foreach ($products as [$store, $category, $name, $price, $stock, $occasionSlugs, $featured]) {
            $slug = Str::slug($name);

            $product = Product::create([
                'store_id' => $stores[$store],
                'category_id' => $categories[$category],
                'name' => $name,
                'slug' => $slug,
                'description' => $name.'. Wrapped and delivered by our partner store.',
                'image' => 'products/'.$slug.'.jpg',
                'price' => $price,
                'stock_quantity' => $stock,
                'is_active' => $store !== 'nova-tech', // paused store: hide its products
            ]);

            if ($featured) {
                $product->forceFill(['featured_until' => now()->addDays(14)])->save();
            }

            // Fill the pivot table occasion_product
            $product->occasions()->attach(
                collect($occasionSlugs)->map(fn ($s) => $occasions[$s])->all()
            );
        }
    }
}
