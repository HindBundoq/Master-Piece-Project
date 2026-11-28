<?php

/*
|--------------------------------------------------------------------------
| ToGift settings
|--------------------------------------------------------------------------
| Small fixed lists that do not need their own database tables (YAGNI).
| Read them anywhere with config('togift.delivery_fees.inside_amman').
| Money values are in JOD (3 decimals).
*/

return [

    'plans' => [
        'basic' => ['name' => 'Basic', 'monthly_fee' => 20.000],
        'premium' => ['name' => 'Premium', 'monthly_fee' => 50.000],
    ],

    'free_months_for_new_stores' => 6,

    'delivery_fees' => [
        'inside_amman' => 2.000,
        'outside_amman' => 4.000,
    ],

    'wrapping_options' => [
        'kraft' => ['name' => 'Classic kraft paper', 'price' => 0.000],
        'ribbon_box' => ['name' => 'Burgundy ribbon box', 'price' => 3.000],
        'luxury_box' => ['name' => 'Luxury gift box', 'price' => 5.000],
    ],

    'points_per_jod' => 1,

    'max_wishlist_items' => 30,

];
