<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class FollowSeeder extends Seeder
{
    public function run(): void
    {
        $u = User::where('role', 'user')->get()->keyBy('username');

        // [follower, following]. A pair in both directions = friends.
        $follows = [
            ['zain.h', 'ahmad.n'], ['ahmad.n', 'zain.h'],   // friends
            ['saba.k', 'lina.o'], ['lina.o', 'saba.k'],     // friends
            ['omar.s', 'lina.o'],
            ['rania.m', 'zain.h'], ['zain.h', 'rania.m'],   // friends
            ['omar.s', 'ahmad.n'],
            ['saba.k', 'ahmad.n'],
            ['lina.o', 'zain.h'],
        ];

        foreach ($follows as [$follower, $following]) {
            $u[$follower]->following()->attach($u[$following]->id);
        }
    }
}
