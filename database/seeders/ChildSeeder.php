<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChildSeeder extends Seeder
{
    public function run(): void
    {
        $parent = User::where('email', 'parent@manara.test')->first();

        if (!$parent) {
            throw new \Exception('Test Parent not found. Run UserSeeder first.');
        }

        $children = [
            [
                'name' => 'Ahmad',
                'age' => 8,
                'gender' => 'male',
            ],
            [
                'name' => 'Sara',
                'age' => 7,
                'gender' => 'female',
            ],
        ];

        foreach ($children as $child) {
            DB::table('children')->updateOrInsert(
                [
                    'name' => $child['name'],
                    'parent_id' => $parent->id,
                ],
                [
                    'age' => $child['age'],
                    'gender' => $child['gender'],
                ]
            );
        }
    }
}
