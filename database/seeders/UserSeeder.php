<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Admin account + demo members (wishers and gifters).
     * All demo passwords are "password". Change the admin password in production.
     */
    public function run(): void
    {
        // forceFill() is used because "role" is not mass assignable (security).
        (new User)->forceFill([
            'first_name' => 'ToGift',
            'last_name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@togift.test',
            'password' => 'password',
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();

        $members = [
            ['Zain', 'Haddad', 'zain.h', 'inside_amman', 'Khalda'],
            ['Ahmad', 'Nairat', 'ahmad.n', 'inside_amman', 'Abdoun'],
            ['Saba', 'Khalil', 'saba.k', 'outside_amman', 'Irbid'],
            ['Lina', 'Odeh', 'lina.o', 'inside_amman', 'Sweifieh'],
            ['Omar', 'Saleh', 'omar.s', 'inside_amman', 'Jabal Amman'],
            ['Rania', 'Mansour', 'rania.m', 'outside_amman', 'Zarqa'],
        ];

        foreach ($members as $i => [$first, $last, $username, $zone, $area]) {
            User::create([
                'first_name' => $first,
                'last_name' => $last,
                'username' => $username,
                'email' => $username.'@togift.test',
                'phone' => '+96279000000'.($i + 1),
                'password' => 'password',
                'address_zone' => $zone,
                'address_area' => $area,
                'address_details' => 'Building '.($i + 3).', apartment '.($i + 1),
            ])->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
