<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionAttemptSeeder extends Seeder
{
    public function run(): void
    {
        $parent = User::where('email', 'parent@manara.test')->first();

        if (!$parent) {
            throw new \Exception('Test Parent not found. Run UserSeeder first.');
        }

        $child = DB::table('children')
            ->where('name', 'Ahmad')
            ->where('parent_id', $parent->id)
            ->first();

        if (!$child) {
            throw new \Exception('Ahmad not found. Run ChildSeeder first.');
        }

        $activity = DB::table('activity')
            ->where('name', 'Addition Practice')
            ->first();

        if (!$activity) {
            throw new \Exception('Activity not found. Run ActivitySeeder first.');
        }

        $attempts = [
            [
                'question_text' => 'How much is 2 + 3?',
                'child_answer' => '5',
                'is_correct' => true,
                'attempt_number' => 1,
            ],
            [
                'question_text' => 'How much is 4 + 2?',
                'child_answer' => '6',
                'is_correct' => true,
                'attempt_number' => 1,
            ],
        ];

        foreach ($attempts as $attempt) {
            $question = DB::table('questions')
                ->where('activity_id', $activity->id)
                ->where('text', $attempt['question_text'])
                ->first();

            if (!$question) {
                throw new \Exception("Question not found: {$attempt['question_text']}");
            }

            DB::table('question_attempts')->updateOrInsert(
                [
                    'child_id' => $child->id,
                    'question_id' => $question->id,
                    'attempt_number' => $attempt['attempt_number'],
                ],
                [
                    'child_answer' => $attempt['child_answer'],
                    'is_correct' => $attempt['is_correct'],
                    'answered_at' => now(),
                ]
            );
        }
    }
}
