<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnswerOptionSeeder extends Seeder
{
    public function run(): void
    {
        $activity = DB::table('activity')
            ->where('name', 'Addition Practice')
            ->first();

        if (!$activity) {
            throw new \Exception('Activity not found. Run ActivitySeeder first.');
        }

        $questions = [
            'How much is 2 + 3?' => [
                ['option' => '4', 'is_correct' => false],
                ['option' => '5', 'is_correct' => true],
                ['option' => '6', 'is_correct' => false],
                ['option' => '7', 'is_correct' => false],
            ],

            'How much is 4 + 2?' => [
                ['option' => '5', 'is_correct' => false],
                ['option' => '6', 'is_correct' => true],
                ['option' => '7', 'is_correct' => false],
                ['option' => '8', 'is_correct' => false],
            ],
        ];

        foreach ($questions as $questionText => $options) {
            $question = DB::table('questions')
                ->where('activity_id', $activity->id)
                ->where('text', $questionText)
                ->first();

            if (!$question) {
                throw new \Exception("Question not found: {$questionText}");
            }

            foreach ($options as $option) {
                DB::table('answer_options')->updateOrInsert(
                    [
                        'id_question' => $question->id,
                        'option' => $option['option'],
                    ],
                    [
                        'is_correct' => $option['is_correct'],
                    ]
                );
            }
        }
    }
}
