<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * The order matters: a table is seeded after the tables it points to (foreign keys).
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            OccasionSeeder::class,
            StoreSeeder::class,
            ProductSeeder::class,
            FollowSeeder::class,
            UserOccasionSeeder::class,
            WishlistItemSeeder::class,
            ContributionSeeder::class,
            OrderSeeder::class,
            WalletTransactionSeeder::class,
            ReportSeeder::class,
            AiInteractionSeeder::class,
        ]);
    }
}
