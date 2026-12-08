<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        $world = DB::table('worlds')
            ->where('name', 'Mathematics World')
            ->first();

        if (!$world) {
            throw new \Exception('Mathematics World not found. Run WorldSeeder first.');
        }

        DB::table('activity')->updateOrInsert(
            [
                'name' => 'Addition Practice',
                'world_id' => $world->id,
            ],
            [
                'level_difficulty' => 1,
                'mark' => 10,
            ]
        );
    }
}
