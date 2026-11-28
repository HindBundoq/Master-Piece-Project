<?php

namespace Database\Seeders;

use App\Models\AiInteraction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class AiInteractionSeeder extends Seeder
{
    public function run(): void
    {
        $omar = User::where('username', 'omar.s')->first();

        AiInteraction::create([
            'user_id' => $omar->id,
            'tool' => 'gift_advisor',
            'user_input' => 'My colleague is in hospital, budget 30 JOD',
            'understood' => ['person' => 'colleague', 'occasion' => 'Get well soon', 'budget' => 30],
            'response' => 'Here are gentle get-well gifts within 30 JOD.',
            'suggested_product_ids' => Product::whereIn('slug', ['vanilla-body-lotion'])->pluck('id')->all(),
            'feedback' => 'helpful',
        ]);

        AiInteraction::create([
            'user_id' => null, // guest
            'tool' => 'gift_advisor',
            'user_input' => 'Graduation gift for my brother, around 80 JOD',
            'understood' => ['person' => 'brother', 'occasion' => 'Graduation', 'budget' => 80],
            'response' => 'Here are graduation gifts around 80 JOD.',
            'suggested_product_ids' => Product::whereIn('slug', ['wireless-noise-cancelling-headphones', 'everyday-canvas-backpack'])->pluck('id')->all(),
            'feedback' => null,
        ]);
    }
}
