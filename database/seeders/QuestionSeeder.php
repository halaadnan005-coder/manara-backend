<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $activity = DB::table('activity')
            ->where('name', 'Addition Practice')
            ->first();

        if (!$activity) {
            throw new \Exception('Addition Practice not found. Run ActivitySeeder first.');
        }

        $questions = [
            'How much is 2 + 3?',
            'How much is 4 + 2?',
        ];

        foreach ($questions as $questionText) {
            DB::table('questions')->updateOrInsert(
                [
                    'activity_id' => $activity->id,
                    'text' => $questionText,
                ],
                [
                    'media' => null,
                    'question_type' => 'multiple_choice',
                ]
            );
        }
    }
}
