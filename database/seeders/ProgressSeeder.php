<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProgressSeeder extends Seeder
{
    public function run(): void
    {
        $parent = User::where('email', 'parent@manara.test')->first();

        if (!$parent) {
            throw new \Exception('Test Parent not found. Run UserSeeder first.');
        }

        $activity = DB::table('activity')
            ->where('name', 'Addition Practice')
            ->first();

        if (!$activity) {
            throw new \Exception('Activity not found. Run ActivitySeeder first.');
        }

        $children = [
            ['name' => 'Ahmad', 'score' => 10, 'status' => 'completed'],
            ['name' => 'Sara', 'score' => 0, 'status' => 'not_started'],
        ];

        foreach ($children as $childData) {
            $child = DB::table('children')
                ->where('name', $childData['name'])
                ->where('parent_id', $parent->id)
                ->first();

            if (!$child) {
                throw new \Exception("Child not found: {$childData['name']}");
            }

            $exists = DB::table('progress')
                ->where('child_id', $child->id)
                ->where('activity_id', $activity->id)
                ->exists();

            if (!$exists) {
                DB::table('progress')->insert([
                    'child_id' => $child->id,
                    'activity_id' => $activity->id,
                    'score' => $childData['score'],
                    'status' => $childData['status'],
                ]);
            }
        }
    }
}
