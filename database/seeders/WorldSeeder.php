<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorldSeeder extends Seeder
{
    public function run(): void
    {
        $worlds = [
            'Mathematics World',
            'Arabic Language World',
            'English Language World',
            'Science World',
        ];

        foreach ($worlds as $world) {
            $exists = DB::table('worlds')
                ->where('name', $world)
                ->exists();

            if (!$exists) {
                DB::table('worlds')->insert([
                    'name' => $world,
                    'is_active' => true,
                ]);
            }
        }
    }
}
